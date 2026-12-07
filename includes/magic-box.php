<?php
require_once __DIR__.'/magic-box-database.php';
require_once __DIR__.'/meta-capi.php';

function mb_escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function mb_session(): void {
    if (session_status()!==PHP_SESSION_ACTIVE) {
        session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
        session_start();
    }
    $_SESSION['mb_csrf'] ??= bin2hex(random_bytes(24));
    $_SESSION['mb_visitor'] ??= bin2hex(random_bytes(32));
}
function mb_validate(array $input): array {
    foreach (['name','email','phone','country'] as $key) if (!is_string($input[$key]??null)) throw new InvalidArgumentException('Coordonnées invalides.');
    // Normalise every kind of space (incl. non-breaking spaces from autofill / mobile keyboards).
    $name=trim(preg_replace('/[\s\x{00A0}\x{2007}\x{202F}\x{200B}\x{FEFF}]+/u',' ',$input['name']));
    if (mb_strlen($name)<2 || preg_match('/[\x00-\x1f<>]/u',$name)) throw new InvalidArgumentException('Indiquez votre nom complet.');
    $parts=explode(' ',$name,2);
    // A single word is accepted: it is used as both first and last name for Chariow.
    if (count($parts)<2) $parts=[$parts[0],$parts[0]];
    $parts=[mb_substr($parts[0],0,50),mb_substr($parts[1],0,50)];
    $name=mb_substr($name,0,101);
    $email=strtolower(trim($input['email']));
    if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Adresse email invalide.');
    $country=strtoupper($input['country']);
    $codes=['CM'=>'237','FR'=>'33','CI'=>'225','SN'=>'221','GA'=>'241','CG'=>'242','TD'=>'235','BE'=>'32','CA'=>'1','US'=>'1','NG'=>'234'];
    if (!isset($codes[$country])) throw new InvalidArgumentException('Pays non pris en charge.');
    $phone=preg_replace('/[\s().-]/','',$input['phone']);
    if (str_starts_with($phone,'00')) $phone='+'.substr($phone,2);
    if (!str_starts_with($phone,'+')) $phone='+'.$codes[$country].ltrim($phone,'0');
    if (!preg_match('/^\+[1-9][0-9]{7,14}$/',$phone) || !str_starts_with($phone,'+'.$codes[$country]) || ($country==='CM' && !preg_match('/^\+237[26][0-9]{8}$/',$phone))) throw new InvalidArgumentException('Numéro international invalide pour ce pays.');
    if (($input['consent']??false)!==true) throw new InvalidArgumentException('Votre accord est nécessaire pour traiter la commande.');
    return compact('name','email','phone','country','parts')+['national'=>substr($phone,1+strlen($codes[$country])),'marketing'=>($input['marketing']??false)===true];
}
function mb_edition(PDO $pdo): ?array {
    $q=$pdo->prepare('SELECT * FROM magic_box_editions WHERE month_key=?');
    $q->execute([(new DateTimeImmutable('now',new DateTimeZone('Africa/Douala')))->format('Y-m')]);
    return $q->fetch() ?: null;
}
function mb_stock(PDO $pdo,int $edition): array {
    $q=$pdo->prepare("SELECT COUNT(*) used, COALESCE(SUM(payment_status='paid'),0) paid FROM magic_box_orders WHERE edition_id=? AND payment_status<>'failed'");
    $q->execute([$edition]); return $q->fetch();
}
function mb_products(?PDO $pdo,?array $edition): array {
    if ($pdo && $edition) {
        $q=$pdo->prepare('SELECT name,price,image,description FROM magic_box_products WHERE edition_id=? AND active=1 ORDER BY sort_order,id');$q->execute([$edition['id']]);$rows=$q->fetchAll();
        if ($rows) return $rows;
        $q=$pdo->prepare('SELECT COUNT(*) FROM magic_box_products WHERE edition_id=?');$q->execute([$edition['id']]);
        if ((int)$q->fetchColumn()>0) return [];
    }
    return json_decode(file_get_contents(__DIR__.'/magic-box-products.json'),true);
}
function mb_provider_ready(array $provider,int $price,int $capacity): bool {
    $quantity=$provider['quantity']??null;
    $total=is_array($quantity)?($quantity['total']??$quantity['value']??null):$quantity;
    return in_array($provider['type']??'', ['downloadable','bundle'],true)
        && ($provider['status']??'')==='published'
        && ($provider['pricing']['type']??'')==='one_time'
        && ($provider['pricing']['effective']['currency']??'')==='XAF'
        && (float)($provider['pricing']['effective']['value']??-1)===(float)$price
        && is_numeric($total) && (int)$total>0 && (int)$total<=$capacity
        && empty($provider['settings']['auto_replenish_quantity']['is_enabled']);
}
function mb_sale_id_valid($id): bool {
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,80}$/D',$id)===1;
}
function mb_return_url(): ?string {
    $host=$_SERVER['HTTP_HOST']??'';
    if (in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true) && preg_match('/^(127\.0\.0\.1|localhost)(:[0-9]{1,5})?$/D',$host)) return null;
    $base=rtrim(getenv('MAGIC_BOX_BASE_URL') ?: (getenv('MONCV_BASE_URL') ?: 'https://moncvpro.hiremeguide.com'),'/');
    if (parse_url($base,PHP_URL_SCHEME)!=='https') throw new RuntimeException('Production return URL requires HTTPS');
    return $base.'/magic-box/success';
}
function mb_checkout_result(array $response,int $expected): array {
    $sale=$response['purchase']??[];
    if (!mb_sale_id_valid($sale['id']??null)) throw new RuntimeException('Invalid checkout sale');
    if (isset($sale['amount']) && (($sale['amount']['currency']??'')!=='XAF' || !is_numeric($sale['amount']['value']??null) || (float)$sale['amount']['value']!==(float)$expected)) throw new RuntimeException('Checkout amount mismatch');
    if (($response['step']??'')==='completed') return ['sale_id'=>$sale['id'],'url'=>null];
    $url=$response['payment']['checkout_url']??null;
    if (($response['step']??'')!=='payment' || !is_string($url) || !filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME)!=='https' || !isset($sale['amount'])) throw new RuntimeException('Invalid checkout destination');
    return ['sale_id'=>$sale['id'],'url'=>$url];
}
function mb_api(string $path,?array $body=null): array {
    $key=getenv('CHARIOW_API_KEY') ?: '';
    if ($key==='') throw new RuntimeException('Checkout not configured');
    $ch=curl_init('https://api.chariow.com/v1/'.$path);
    $caBundle=getenv('CHARIOW_CA_BUNDLE') ?: '';
    if ($caBundle!=='' && !is_readable($caBundle)) throw new RuntimeException('Chariow CA bundle unavailable');
    if ($caBundle!=='') curl_setopt($ch,CURLOPT_CAINFO,$caBundle);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json','Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false]);
    if ($body!==null) curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR)]);
    $raw=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $transport=curl_errno($ch); curl_close($ch);
    if ($raw===false || $status<200 || $status>=300) { error_log('Magic Box Chariow HTTP '.(int)$status.' transport '.(int)$transport); throw new RuntimeException('Chariow unavailable',(int)$status); }
    $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR)['data']??null;
    if (!is_array($data)) throw new RuntimeException('Invalid provider response');
    return $data;
}
function mb_event(PDO $pdo,string $event,?int $order=null): void {
    $pdo->prepare('INSERT INTO magic_box_events(visitor,event,order_id) VALUES (?,?,?)')->execute([$_SESSION['mb_visitor']??hash('sha256','server'),$event,$order]);
}
function mb_order(PDO $pdo): ?array {
    $access=$_SESSION['mb_access']??null;
    if (!$access) return null;
    $q=$pdo->prepare('SELECT o.*,c.name,c.email,e.whatsapp FROM magic_box_orders o JOIN magic_box_customers c ON c.id=o.customer_id JOIN magic_box_editions e ON e.id=o.edition_id WHERE o.reference=? AND o.access_hash=?');
    $q->execute([$access['reference'],hash('sha256',$access['token'])]); return $q->fetch() ?: null;
}
// GET /sales is the authority, never a browser parameter or a manually set status.
function mb_sale_valid(array $sale,array $order): bool {
    return ($sale['id']??'')===$order['sale_id'] && ($sale['product']['id']??'')===$order['product_id'] && ($sale['amount']['currency']??'')==='XAF' && is_numeric($sale['amount']['value']??null) && (float)$sale['amount']['value']===(float)$order['amount'] && strtolower($sale['customer']['email']??'')===$order['email'];
}
function mb_verify(PDO $pdo,array $order,bool $force=false): array {
    if (!$order['sale_id'] || $order['payment_status']==='paid') return $order;
    if (!$force && $order['checked_at'] && (new DateTimeImmutable($order['checked_at'],new DateTimeZone('Africa/Douala')))->getTimestamp()>time()-15) return $order;
    $sale=mb_api('sales/'.rawurlencode($order['sale_id']));
    $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM magic_box_editions WHERE id=? FOR UPDATE')->execute([$order['edition_id']]);
        $q=$pdo->prepare('SELECT * FROM magic_box_orders WHERE id=? FOR UPDATE'); $q->execute([$order['id']]); $locked=$q->fetch();
        if ($locked['payment_status']==='paid') { $pdo->commit(); return array_replace($order,$locked); }
        $valid=mb_sale_valid($sale,$order);
        $state=$valid && in_array($sale['status']??'', ['completed','settled'],true) ? 'paid' : ($valid ? $locked['payment_status'] : 'review');
        // Provider-created sales retain a slot even when failed/abandoned: Chariow can reconcile late payments.
        $pdo->prepare('UPDATE magic_box_orders SET payment_status=?,provider_state=?,checked_at=NOW(),verified_at=IF(?=\'paid\',NOW(),verified_at) WHERE id=?')->execute([$state,substr((string)($sale['status']??'unknown'),0,30),$state,$order['id']]);
        if ($state==='paid') { mb_event($pdo,'payment_confirmed',(int)$order['id']); $pdo->prepare("INSERT INTO magic_box_history(order_id,action,actor) VALUES (?,'payment_verified','Chariow API')")->execute([$order['id']]); }
        $pdo->commit();
        $q=$pdo->prepare('SELECT o.*,c.email,c.name,c.phone,c.marketing_consent,e.whatsapp FROM magic_box_orders o JOIN magic_box_customers c ON c.id=o.customer_id JOIN magic_box_editions e ON e.id=o.edition_id WHERE o.id=?');$q->execute([$order['id']]);$row=$q->fetch();if($state==='paid'&&$row)mb_capi_purchase($row);return $row;
    } catch(Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}

function mb_verification_message(array $order): string {
    $reference=$order['reference']??'';
    $sale=$order['sale_id']??'';
    if (!$sale) return $reference.' : aucune référence Chariow enregistrée. Un rapprochement est nécessaire ; aucun paiement ne peut être confirmé.';
    if (($order['payment_status']??'')==='paid') return $reference.' : paiement confirmé pour la vente '.$sale.'. Vous pouvez poursuivre la livraison.';
    if (($order['payment_status']??'')==='review') return $reference.' : vente '.$sale.' à examiner. Le produit, le montant, la devise ou l’email ne correspond pas à cette commande. La livraison reste bloquée.';
    if (in_array($order['provider_state']??'', ['failed','abandoned'],true)) return $reference.' : Chariow indique un paiement échoué ou abandonné pour '.$sale.'. Cette vente n’est pas payée. Le bouton ne recherche pas une autre vente réussie.';
    return $reference.' : la vente '.$sale.' n’est pas encore confirmée par Chariow. La livraison reste bloquée.';
}
