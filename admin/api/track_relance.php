<?php
session_start();
if (!isset($_SESSION['admin'])) { http_response_code(401); exit('Unauthorized'); }
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/prospect_helper.php';
require_once __DIR__ . '/../includes/activity_helper.php';
require_once __DIR__ . '/../../includes/order-resume.php';
prepareProspectTracking($pdo);
$id = (int)($_GET['id'] ?? 0);
$url = $_GET['url'] ?? '';
$parts = parse_url($url);
if (!$id || !$parts || ($parts['scheme'] ?? '') !== 'https'
    || !in_array(strtolower($parts['host'] ?? ''), ['wa.me', 'api.whatsapp.com'])) {
    http_response_code(400); exit('Invalid WhatsApp request.');
}
if (!preg_match('/^L(\d{1,2})$/', $_GET['type'] ?? '', $match)) {
    http_response_code(400); exit('Invalid level.');
}
$level = (int)$match[1];
$expected = filter_var($_GET['expected_stage'] ?? null, FILTER_VALIDATE_INT);
if ($level < 1 || $level > 11 || $expected === false || $expected === null) {
    http_response_code(400); exit('Refresh the prospects page before opening a follow-up.');
}
$prospectQuery=$pdo->prepare("SELECT * FROM prospects WHERE id=? AND status IN ('pending','lead_audit')");
$prospectQuery->execute([$id]);$prospect=$prospectQuery->fetch();
if(!$prospect){http_response_code(409);exit('Ce prospect n’est plus à relancer. Actualisez la liste.');}
$phone=prospectPhone($prospect['whatsapp']??'');
if(!preg_match('/^[1-9][0-9]{7,14}$/',$phone)){http_response_code(422);exit('Numéro WhatsApp invalide.');}
$orders=$pdo->query("SELECT order_ref,email,whatsapp,payment_status FROM orders WHERE payment_status IN ('verified','pending','pending_draft','failed') ORDER BY id DESC")->fetchAll();
$matchedOrder=null;
foreach($orders as $order){
    if(!prospectMatches($prospect,$order))continue;
    if($order['payment_status']==='verified'){http_response_code(409);exit('Ce client a déjà un achat approuvé. Actualisez la liste.');}
    if(!$matchedOrder && !empty($order['order_ref']))$matchedOrder=$order;
}
try {
    $customerLink=$matchedOrder
        ? 'https://moncvpro.hiremeguide.com/track-cv.php?ref='.rawurlencode($matchedOrder['order_ref']).'&src=whatsapp'
        : createOrderResumeLink($pdo,$id);
}catch(Throwable $error){error_log('WhatsApp resume link unavailable');http_response_code(503);exit('Lien de reprise indisponible. Réessayez.');}
parse_str($parts['query']??'', $whatsappQuery);
$text=is_string($whatsappQuery['text']??null)?$whatsappQuery['text']:'';
$text.="\n\n".($matchedOrder?'Suivez votre commande et finalisez votre paiement ici :':'Reprenez votre demande de CV ici :')."\n".$customerLink;
// Always address the selected prospect, even when the incoming template URL differs.
$url='https://wa.me/'.$phone.'?text='.rawurlencode($text);
// Repeated clicks cannot count twice; only the next level advances the admin counter.
if ($level === $expected + 1) {
    $stmt = $pdo->prepare("UPDATE prospects SET manual_followup_stage = ?, last_followup = NOW() WHERE id = ? AND manual_followup_stage = ? AND status IN ('pending', 'lead_audit')");
    $stmt->execute([$level, $id, $expected]);
    if ($stmt->rowCount()) log_activity('Relance WhatsApp', "Prospect #$id : niveau L$level ouvert par l'administrateur.");
}
header('Location: ' . $url);
exit;
