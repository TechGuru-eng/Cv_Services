<?php
require_once __DIR__.'/../includes/magic-box.php';
mb_session();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
function mb_reply(int $status,array $data): never { http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD']!=='POST') mb_reply(405,['error'=>'POST requis.']);
if (!is_string($_SERVER['HTTP_X_CSRF_TOKEN']??null) || !hash_equals($_SESSION['mb_csrf'],$_SERVER['HTTP_X_CSRF_TOKEN'])) mb_reply(403,['error'=>'Actualisez la page et réessayez.']);
if ((int)($_SERVER['CONTENT_LENGTH']??0)>8192) mb_reply(413,['error'=>'Requête trop volumineuse.']);
try {
    $input=json_decode(file_get_contents('php://input',false,null,0,8193),true,16,JSON_THROW_ON_ERROR);
    if (!is_array($input)) throw new InvalidArgumentException('Requête invalide.');
    $pdo=hiremeDatabaseConnect();
    $action=$input['action']??'';
    if ($action==='status') {
        $order=mb_order($pdo);
        if (!$order) mb_reply(404,['error'=>'Commande inaccessible dans cette session.']);
        try { $order=mb_verify($pdo,$order); } catch(Throwable $e) { /* remain unverified on provider outage */ }
        mb_reply(200,['status'=>$order['payment_status'],'provider_state'=>$order['provider_state'],'reference'=>$order['reference']]);
    }
    if ($action==='whatsapp') {
        $o=mb_order($pdo);
        if (!$o || $o['payment_status']!=='paid') mb_reply(403,['error'=>'Paiement non confirmé.']);
        if (!preg_match('/^\+[1-9][0-9]{7,14}$/',$o['whatsapp'])) mb_reply(503,['error'=>'Contact WhatsApp non configuré.']);
        $pdo->prepare("UPDATE magic_box_orders SET fulfillment='whatsapp_contacted' WHERE id=? AND fulfillment='pending'")->execute([$o['id']]);
        mb_event($pdo,'whatsapp_opened',(int)$o['id']);
        $message="Bonjour HireMe, je viens d’acheter la HireMe Magic Box à ".$o['amount']." FCFA. Mon paiement est confirmé. Ma référence : ".$o['reference'].". Je souhaite recevoir mes produits numériques et activer mon accès Premium de 30 jours sur @HireMeJobsBot.";
        mb_reply(200,['url'=>'https://wa.me/'.substr($o['whatsapp'],1).'?text='.rawurlencode($message)]);
    }
    if ($action==='event') {
        if (!in_array($input['event']??'', ['landing_view','products_view','cta_clicked','form_opened'],true)) throw new InvalidArgumentException('Événement invalide.');
        if (!isset($_SESSION['mb_events'][$input['event']])) { mb_event($pdo,$input['event']); $_SESSION['mb_events'][$input['event']]=true; }
        mb_reply(200,['ok'=>true]);
    }
    if ($action!=='checkout') throw new InvalidArgumentException('Action invalide.');
    $data=mb_validate($input);
    // Database-backed per-IP limit also applies to new browser sessions. Raw IP is never stored.
    $ip=hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'magic-box-rate');
    $q=$pdo->prepare("SELECT COUNT(*) FROM magic_box_events WHERE visitor=? AND event='checkout_attempt' AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)"); $q->execute([$ip]);
    if ((int)$q->fetchColumn()>=8) mb_reply(429,['error'=>'Trop de tentatives. Réessayez dans 15 minutes.']);
    $pdo->prepare("INSERT INTO magic_box_events(visitor,event) VALUES (?,'checkout_attempt')")->execute([$ip]);
    $edition=mb_edition($pdo);
    if (!$edition || $edition['status']!=='open' || !$edition['rights_confirmed'] || !$edition['product_id'] || !getenv('CHARIOW_API_KEY')) mb_reply(503,['error'=>'Les ventes de cette édition ne sont pas encore ouvertes.']);
    $provider=mb_api('products/'.rawurlencode($edition['product_id']));
    $providerPrice=$provider['pricing']['effective']['value']??null;
    $localFreeTest=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true) && is_numeric($providerPrice) && (float)$providerPrice===0.0;
    $testPrice=getenv('MAGIC_BOX_TEST_PRICE');
    $approvedLocalTest=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)
        && $testPrice!==false && ctype_digit($testPrice)
        && $data['email']===(getenv('MAGIC_BOX_TEST_EMAIL') ?: '')
        && $data['phone']===(getenv('MAGIC_BOX_TEST_PHONE') ?: '')
        && is_numeric($providerPrice) && (float)$providerPrice===(float)$testPrice;
    $expectedAmount=$approvedLocalTest ? (int)$testPrice : ($localFreeTest ? 0 : (int)$edition['price']);
    if (!mb_provider_ready($provider,$expectedAmount,(int)$edition['capacity'])) mb_reply(409,['error'=>'Le prix ou la configuration Chariow a changé. Contactez HireMe avant de continuer.']);
    if (!mb_products($pdo,$edition)) mb_reply(503,['error'=>'Le contenu de cette édition est en préparation.']);
    $pdo->beginTransaction();
    $q=$pdo->prepare('SELECT * FROM magic_box_editions WHERE id=? FOR UPDATE'); $q->execute([$edition['id']]); $edition=$q->fetch();
    if ($edition['status']!=='open') throw new InvalidArgumentException('Cette édition est fermée.');
    $pdo->prepare('INSERT INTO magic_box_customers(email,name,phone,country,marketing_consent,consent_at,marketing_at) VALUES (?,?,?,?,?,NOW(),IF(?=1,NOW(),NULL)) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),name=VALUES(name),phone=VALUES(phone),country=VALUES(country),marketing_consent=VALUES(marketing_consent),consent_at=NOW(),marketing_at=VALUES(marketing_at)')->execute([$data['email'],$data['name'],$data['phone'],$data['country'],(int)$data['marketing'],(int)$data['marketing']]);
    $customer=(int)$pdo->lastInsertId();
    $q=$pdo->prepare('SELECT * FROM magic_box_orders WHERE customer_id=? AND edition_id=? FOR UPDATE'); $q->execute([$customer,$edition['id']]); $existing=$q->fetch();
    // Never reveal or take over another browser's order using an email address alone.
    if ($existing) {
        $access=$_SESSION['mb_access']??[];
        if (($access['reference']??'')!==$existing['reference'] || !hash_equals($existing['access_hash'],hash('sha256',$access['token']??''))) throw new InvalidArgumentException('Une commande existe déjà pour cette édition. Reprenez la session initiale ou contactez HireMe.');
        $pdo->commit();
        if ($existing['payment_status']==='paid') mb_reply(200,['url'=>'/magic-box/success']);
        if ($existing['checkout_url']) mb_reply(200,['url'=>$existing['checkout_url']]);
        mb_reply(409,['error'=>'Votre demande est enregistrée et nécessite une vérification. Ne créez pas un second paiement.']);
    }
    $stock=mb_stock($pdo,(int)$edition['id']);
    if ((int)$stock['used']>=(int)$edition['capacity']) throw new InvalidArgumentException('Cette édition est épuisée ou les derniers coffrets sont réservés.');
    $token=bin2hex(random_bytes(32)); $ref='HM-MB-'.str_replace('-','',$edition['month_key']).'-'.strtoupper(bin2hex(random_bytes(5)));
    $pdo->prepare("INSERT INTO magic_box_orders(reference,customer_id,edition_id,access_hash,idempotency_key,amount,product_id,payment_status) VALUES (?,?,?,?,?,?,?,'initiating')")->execute([$ref,$customer,$edition['id'],hash('sha256',$token),hash('sha256',$customer.':'.$edition['id']),$expectedAmount,$edition['product_id']]);
    $id=(int)$pdo->lastInsertId(); $_SESSION['mb_access']=['reference'=>$ref,'token'=>$token];
    mb_event($pdo,'lead_captured',$id); $pdo->commit();
    $returnUrl=mb_return_url();
    $checkoutBody=['product_id'=>$edition['product_id'],'email'=>$data['email'],'first_name'=>$data['parts'][0],'last_name'=>$data['parts'][1],'phone'=>['number'=>$data['national'],'country_code'=>$data['country']],'payment_currency'=>'XAF','custom_metadata'=>['order_ref'=>$ref,'edition'=>$edition['month_key']]];
    if ($returnUrl!==null) $checkoutBody['redirect_url']=$returnUrl;
    $response=mb_api('checkout',$checkoutBody);
    // Persist provider evidence before parsing the destination: never lose a created sale.
    $providerId=$response['purchase']['id']??null;
    if (mb_sale_id_valid($providerId)) $pdo->prepare("UPDATE magic_box_orders SET sale_id=?,payment_status='review' WHERE id=?")->execute([$providerId,$id]);
    if (($response['step']??'')==='already_purchased') {
        $pdo->prepare("UPDATE magic_box_orders SET payment_status='failed' WHERE id=? AND sale_id IS NULL")->execute([$id]);
        mb_reply(409,['error'=>'Chariow indique que cette adresse possède déjà ce produit. Contactez HireMe pour retrouver votre accès.']);
    }
    $checkout=mb_checkout_result($response,$expectedAmount);
    $pdo->prepare("UPDATE magic_box_orders SET checkout_url=?,payment_status='pending' WHERE id=?")->execute([$checkout['url'],$id]);
    mb_event($pdo,'checkout_started',$id);
    if ($checkout['url']===null) {
        $order=mb_order($pdo);mb_verify($pdo,$order);
        mb_reply(200,['url'=>'/magic-box/success']);
    }
    mb_reply(200,['url'=>$checkout['url']]);
} catch (InvalidArgumentException $e) { if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack(); mb_reply(422,['error'=>$e->getMessage()]); }
catch (Throwable $e) { if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack(); error_log('Magic Box operation unavailable.'); mb_reply(503,['error'=>'Service momentanément indisponible. Si votre demande a été enregistrée, conservez cette session et contactez HireMe avant tout nouveau paiement.']); }
