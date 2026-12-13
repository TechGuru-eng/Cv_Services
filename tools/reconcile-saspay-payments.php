<?php
/**
 * Reconcile stale SasPay checkouts. Run from Hostinger Cron Jobs every 10 minutes:
 * php /absolute/path/to/public_html/tools/reconcile-saspay-payments.php
 *
 * The job is CLI-only. It checks provider state before changing local payment
 * state, verifies successful transactions, and only cancels a session after 24h.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/saspay-payment.php';
require_once __DIR__ . '/../admin/config/db.php';

$client = SasPayClient::fromEnvironment();
$lock = (int)$pdo->query("SELECT GET_LOCK('moncv_saspay_reconcile', 0)")->fetchColumn();
if ($lock !== 1) {
    echo json_encode(['skipped' => 'another reconciliation is already running'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit;
}

$payments = $pdo->query("SELECT * FROM saspay_payments WHERE order_type='cv' AND status='PENDING' AND created_at <= DATE_SUB(NOW(), INTERVAL 10 MINUTE) ORDER BY created_at ASC LIMIT 8")
    ->fetchAll(PDO::FETCH_ASSOC);
$counts = ['checked' => 0, 'paid' => 0, 'failed' => 0, 'cancelled' => 0, 'still_pending' => 0, 'errors' => 0];

function reconcilePaid(PDO $pdo, SasPayClient $client, array $payment, array $providerState, array &$counts): void
{
    $transactionId = (string)($providerState['transaction_id'] ?? '');
    if ($transactionId === '') {
        $counts['errors']++;
        error_log('SasPay reconcile: PAID session missing transaction ID for payment row ' . (int)$payment['id']);
        return;
    }
    $verified = $client->verifyPayment($transactionId);
    $verified['metadata'] = array_merge(
        is_array($verified['metadata'] ?? null) ? $verified['metadata'] : [],
        ['order_ref' => $payment['order_ref'], 'checkout_session_id' => $payment['checkout_session_id']]
    );
    $pdo->beginTransaction();
    try {
        $result = saspay_apply_success($pdo, $verified, json_encode($providerState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
        $pdo->commit();
        $counts['paid']++;
        if (($result['changed'] ?? false)) send_order_notifications($pdo);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function reconcileFailed(PDO $pdo, array $payment, string $event, array $providerState, array &$counts): void
{
    $providerState['metadata'] = array_merge(
        is_array($providerState['metadata'] ?? null) ? $providerState['metadata'] : [],
        ['order_ref' => $payment['order_ref'], 'checkout_session_id' => $payment['checkout_session_id']]
    );
    if (empty($providerState['failure_reason'])) $providerState['failure_reason'] = 'SasPay checkout ' . strtolower($event === 'transaction.cancelled' ? 'cancelled' : 'failed');
    $pdo->beginTransaction();
    try {
        $result = saspay_apply_failure($pdo, $providerState, $event, json_encode($providerState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
        $pdo->commit();
        $counts[$event === 'transaction.cancelled' ? 'cancelled' : 'failed']++;
        if (($result['changed'] ?? false)) send_order_notifications($pdo);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

try {
foreach ($payments as $payment) {
    $counts['checked']++;
    try {
        $state = $client->checkoutStatus((string)$payment['checkout_session_id']);
        $sessionStatus = strtoupper((string)($state['status'] ?? ''));
        $transactionStatus = strtoupper((string)($state['transaction_status'] ?? ''));

        if ($sessionStatus === 'PAID' && $transactionStatus === 'SUCCESS') {
            reconcilePaid($pdo, $client, $payment, $state, $counts);
            continue;
        }
        if ($transactionStatus === 'FAILED') {
            reconcileFailed($pdo, $payment, 'transaction.failed', $state, $counts);
            continue;
        }
        if ($transactionStatus === 'CANCELLED' || $sessionStatus === 'CANCELLED') {
            reconcileFailed($pdo, $payment, 'transaction.cancelled', $state, $counts);
            continue;
        }
        if ($sessionStatus === 'PENDING' && strtotime((string)$payment['created_at']) <= time() - 86400) {
            try {
                $cancelled = $client->cancelCheckout((string)$payment['checkout_session_id']);
                if (strtoupper((string)($cancelled['status'] ?? '')) === 'CANCELLED') {
                    $cancelled['transaction_id'] = $state['transaction_id'] ?? '';
                    reconcileFailed($pdo, $payment, 'transaction.cancelled', $cancelled, $counts);
                    continue;
                }
                // A race may complete payment during cancellation; verify from SasPay.
                $state = $client->checkoutStatus((string)$payment['checkout_session_id']);
                if (strtoupper((string)($state['status'] ?? '')) === 'PAID' && strtoupper((string)($state['transaction_status'] ?? '')) === 'SUCCESS') {
                    reconcilePaid($pdo, $client, $payment, $state, $counts);
                    continue;
                }
            } catch (SasPayException $e) {
                // A 409 means it stopped being PENDING between the read and cancel.
                if ($e->httpStatus !== 409) throw $e;
                $state = $client->checkoutStatus((string)$payment['checkout_session_id']);
                $sessionStatus = strtoupper((string)($state['status'] ?? ''));
                $transactionStatus = strtoupper((string)($state['transaction_status'] ?? ''));
                if ($sessionStatus === 'PAID' && $transactionStatus === 'SUCCESS') {
                    reconcilePaid($pdo, $client, $payment, $state, $counts);
                    continue;
                }
                if ($transactionStatus === 'FAILED') {
                    reconcileFailed($pdo, $payment, 'transaction.failed', $state, $counts);
                    continue;
                }
                if ($transactionStatus === 'CANCELLED' || $sessionStatus === 'CANCELLED') {
                    reconcileFailed($pdo, $payment, 'transaction.cancelled', $state, $counts);
                    continue;
                }
            }
        }
        $counts['still_pending']++;
    } catch (Throwable $e) {
        $counts['errors']++;
        error_log('SasPay reconcile failed for payment row ' . (int)$payment['id'] . ': ' . get_class($e) . ' (' . $e->getCode() . ')');
    }
}

echo json_encode($counts, JSON_UNESCAPED_SLASHES) . PHP_EOL;
} finally {
    $pdo->query("SELECT RELEASE_LOCK('moncv_saspay_reconcile')");
}
