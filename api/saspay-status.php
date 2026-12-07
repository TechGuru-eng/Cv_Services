<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../includes/saspay-payment.php';
require_once __DIR__ . '/../admin/config/db.php';
$token = (string)($_GET['token'] ?? '');
if (!preg_match('/^[a-f0-9]{48}$/', $token)) { http_response_code(404); exit(json_encode(['error'=>'Not found'])); }
$stmt=$pdo->prepare('SELECT p.*,o.name,o.email,o.package_name FROM saspay_payments p JOIN orders o ON o.id=p.order_id WHERE p.return_token=? LIMIT 1');$stmt->execute([hash('sha256',$token)]);$payment=$stmt->fetch(PDO::FETCH_ASSOC);
if(!$payment){http_response_code(404);exit(json_encode(['error'=>'Not found']));}
if($payment['status']==='SUCCESS')exit(json_encode(['paid'=>true,'redirect_url'=>saspay_details_url($payment)]));
try {
    $status=SasPayClient::fromEnvironment()->checkoutStatus($payment['checkout_session_id']);
    if(($status['status']??'')==='PAID' && ($status['transaction_status']??'')==='SUCCESS') {
        $verified=SasPayClient::fromEnvironment()->verifyPayment((string)$status['transaction_id']);
        $verified['metadata']=['order_ref'=>$payment['order_ref']];
        $pdo->beginTransaction();saspay_apply_success($pdo,$verified,json_encode($verified));$pdo->commit();send_order_notifications($pdo);
        exit(json_encode(['paid'=>true,'redirect_url'=>saspay_details_url($payment)]));
    }
    echo json_encode(['paid'=>false,'status'=>$status['status']??'PENDING']);
} catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('SasPay status check failed: '.$e->getMessage());http_response_code(503);echo json_encode(['error'=>'Unavailable']);}
