<?php
require_once dirname(__DIR__).'/auth.php';
require_once dirname(__DIR__).'/includes/csrf.php';
require_once dirname(__DIR__,2).'/includes/magic-box.php';
require_once dirname(__DIR__,2).'/includes/magic-box-whatsapp.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
function mb_admin_reply(int $code,array $data): never {http_response_code($code);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')mb_admin_reply(405,['error'=>'POST requis.']);
if(!is_string($_POST['csrf_token']??null)||!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']))mb_admin_reply(403,['error'=>'Session expirée. Actualisez la page et reconnectez-vous si nécessaire.']);
$id=filter_var($_POST['order_id']??null,FILTER_VALIDATE_INT);
if(!$id || $id<1)mb_admin_reply(422,['error'=>'Commande invalide.']);
try{
    $q=$pdo->prepare('SELECT o.*,c.email,c.name,c.phone,c.marketing_consent FROM magic_box_orders o JOIN magic_box_customers c ON c.id=o.customer_id WHERE o.id=?');$q->execute([$id]);$order=$q->fetch();
    if(!$order)mb_admin_reply(404,['error'=>'Commande introuvable.']);
    $intent=$_POST['intent']??'verify';
    if(!in_array($intent,['verify','followup','products'],true))mb_admin_reply(422,['error'=>'Action invalide.']);
    if($intent==='products') {
        $products=mb_products($pdo,mb_edition($pdo));
        $url=mb_admin_whatsapp_url($order,$intent,$products);
    } else {
        $order=mb_verify($pdo,$order,true);
        if($intent==='followup')$url=mb_admin_whatsapp_url($order,$intent);
    }
    if(isset($url)){
        $pdo->prepare('INSERT INTO magic_box_history(order_id,action,actor) VALUES (?,?,?)')->execute([$order['id'],'whatsapp_'.$intent.'_opened',substr((string)($_SESSION['admin_email']??'HireMe admin'),0,120)]);
        mb_admin_reply(200,['url'=>$url,'message'=>'Message WhatsApp préparé. L’ouverture ne prouve pas son envoi.']);
    }
    mb_admin_reply(200,['message'=>mb_verification_message($order),'status'=>$order['payment_status'],'provider_state'=>$order['provider_state'],'checked_at'=>$order['checked_at']]);
}catch(InvalidArgumentException $e){mb_admin_reply(409,['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Magic Box admin verification unavailable.');mb_admin_reply(503,['error'=>'Impossible de joindre Chariow ou de mettre à jour la commande. Le paiement n’a pas été modifié manuellement. Réessayez ou vérifiez la configuration API.']);}
