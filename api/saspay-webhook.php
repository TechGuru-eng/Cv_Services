<?php
header('Content-Type: application/json; charset=UTF-8');
function saspay_reply(int $status, array $body): never { http_response_code($status); echo json_encode($body); exit; }
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
    saspay_reply(200, ['ok' => true]);
}
if ($method !== 'POST') saspay_reply(405, ['error' => 'POST required']);
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
$timestamp = $_SERVER['HTTP_X_WEBHOOK_TIMESTAMP'] ?? '';
// Endpoint registration can send an unsigned or partially signed probe.
// Acknowledge it before loading the application so a cold shared-hosting
// worker answers immediately. Real deliveries always include both headers
// and still pass the HMAC verification below.
if ($signature === '' || $timestamp === '') {
    saspay_reply(200, ['ok' => true]);
}
require_once __DIR__ . '/../includes/environment.php';
require_once __DIR__ . '/../includes/saspay-payment.php';
$raw = file_get_contents('php://input', false, null, 0, 262145);
if ($raw === false || strlen($raw) > 262144) saspay_reply(413, ['error' => 'Payload too large']);
$secret = (string)(getenv('SASPAY_WEBHOOK_SECRET') ?: '');
if (!saspay_webhook_signature_valid($raw, $signature, $timestamp, $secret)) saspay_reply(401, ['error' => 'Invalid signature']);
try { $payload = json_decode($raw, true, 512, JSON_THROW_ON_ERROR); }
catch (JsonException) { saspay_reply(400, ['error' => 'Invalid JSON']); }
$event = (string)($payload['event'] ?? ''); $data = $payload['data'] ?? null;
if (!is_array($data)) saspay_reply(400, ['error' => 'Invalid data']);
require_once __DIR__ . '/../admin/config/db.php';
$transactionId = is_array($data) ? (string)($data['id'] ?? $data['transaction_id'] ?? '') : '';
if (in_array($event, ['transaction.success', 'transaction.failed', 'transaction.cancelled'], true) && empty($data['metadata']['order_ref']) && $transactionId !== '') {
    // Transaction webhooks do not guarantee checkout metadata. Resolve the exact
    // local session by asking SasPay which pending checkout owns this transaction.
    try {
        $client = SasPayClient::fromEnvironment();
        $pending = $pdo->query("SELECT order_ref,checkout_session_id FROM saspay_payments WHERE status='PENDING' ORDER BY id DESC LIMIT 25")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pending as $candidate) {
            $checkout = $client->checkoutStatus($candidate['checkout_session_id']);
            if (hash_equals($transactionId, (string)($checkout['transaction_id'] ?? ''))) {
                $data['metadata'] = ['order_ref' => $candidate['order_ref'], 'checkout_session_id' => $candidate['checkout_session_id']];
                break;
            }
        }
    } catch (Throwable $e) {
        error_log('SasPay webhook session resolution deferred: ' . $e->getMessage());
    }
}
$deliveryKey = hash('sha256', $timestamp . '.' . $signature . '.' . $raw);
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT IGNORE INTO saspay_webhook_deliveries (delivery_key,event_type,body_hash) VALUES (?,?,?)');
    $stmt->execute([$deliveryKey, $event, hash('sha256', $raw)]);
    if ($stmt->rowCount() === 0) { $pdo->commit(); saspay_reply(200, ['status' => 'duplicate']); }
    if ($event === 'transaction.success') $result = saspay_apply_success($pdo, $data, $raw);
    elseif (in_array($event, ['transaction.failed', 'transaction.cancelled'], true)) $result = saspay_apply_failure($pdo, $data, $event, $raw);
    elseif (in_array($event, ['transaction.created', 'webhook.test'], true)) $result = ['ignored' => true];
    else { $pdo->rollBack(); saspay_reply(400, ['error' => 'Unknown event']); }
    $pdo->prepare('UPDATE saspay_webhook_deliveries SET processed_at=NOW() WHERE delivery_key=?')->execute([$deliveryKey]);
    $pdo->commit();
    if (($result['changed'] ?? false) && function_exists('fastcgi_finish_request')) {
        register_shutdown_function(function () use ($pdo) {
            fastcgi_finish_request();
            send_order_notifications($pdo);
        });
    }
    saspay_reply(200, ['status' => 'processed', 'result' => $result]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('SasPay webhook failed: ' . $e->getMessage());
    saspay_reply(503, ['error' => 'Retry later']);
}
