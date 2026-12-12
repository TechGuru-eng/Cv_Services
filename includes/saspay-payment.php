<?php
require_once __DIR__ . '/saspay-client.php';
require_once __DIR__ . '/order-notifications.php';

function saspay_webhook_signature_valid(string $raw, string $signature, string $timestamp, string $secret, ?int $now = null): bool
{
    if ($secret === '' || !preg_match('/^[a-f0-9]{64}$/', $signature) || !ctype_digit($timestamp)) return false;
    $now ??= time();
    if (abs($now - (int)$timestamp) > 300) return false;
    return hash_equals(hash_hmac('sha256', $timestamp . '.' . $raw, $secret), $signature);
}

function saspay_public_base_url(): string
{
    $base = rtrim((string)(getenv('APP_URL') ?: (getenv('MONCV_BASE_URL') ?: 'https://moncvpro.hiremeguide.com')), '/');
    if (!filter_var($base, FILTER_VALIDATE_URL) || parse_url($base, PHP_URL_SCHEME) !== 'https') {
        throw new RuntimeException('APP_URL doit être une URL HTTPS valide.');
    }
    return $base;
}

function saspay_decimal_amount(mixed $value): string
{
    // Price calculations can produce an integral float (for example 1050.0)
    // even though the value is valid XAF. Normalize that representation before
    // validating the provider's decimal string format.
    if (is_float($value)) {
        if (!is_finite($value) || $value < 0 || $value > 10000000 || abs($value - round($value, 2)) > 0.000001) {
            throw new RuntimeException('Montant SasPay invalide.');
        }
        $value = number_format($value, 2, '.', '');
    }
    if (!is_string($value) && !is_int($value)) throw new RuntimeException('Montant SasPay invalide.');
    $value = trim((string)$value);
    if (!preg_match('/^(?:0|[1-9]\d*)(?:\.(\d{1,2}))?$/', $value, $matches)) {
        throw new RuntimeException('Montant SasPay invalide.');
    }
    return explode('.', $value, 2)[0] . '.' . str_pad($matches[1] ?? '', 2, '0');
}

function saspay_details_url(array $order): string
{
    return 'details-cv.html?' . http_build_query([
        'name' => (string)($order['name'] ?? ''),
        'email' => (string)($order['email'] ?? ''),
        'package' => (string)($order['package_name'] ?? 'Standard'),
        'order_ref' => (string)($order['order_ref'] ?? ''),
    ], '', '&', PHP_QUERY_RFC3986);
}

function saspay_format_customer_phone(string $phone): string
{
    $phone = trim($phone);
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') return '';
    if (str_starts_with($phone, '+')) return '+' . $digits;
    if (str_starts_with($digits, '00')) return '+' . substr($digits, 2);
    if (str_starts_with($digits, '237')) return '+' . $digits;
    return '+237' . $digits;
}

function saspay_create_order_checkout(PDO $pdo, array $order, ?SasPayClient $client = null): array
{
    $client ??= SasPayClient::fromEnvironment();
    $token = bin2hex(random_bytes(24));
    $returnUrl = saspay_public_base_url() . '/saspay-return.php?token=' . rawurlencode($token);
    $payload = [
        'amount' => saspay_decimal_amount($order['amount']),
        'currency' => 'XAF',
        'description' => mb_substr('HireMe ' . $order['package_name'] . ' — ' . $order['order_ref'], 0, 255),
        'country' => 'CM',
        'customer_email' => $order['email'],
        'customer_name' => $order['name'],
        'customer_phone' => saspay_format_customer_phone((string)$order['whatsapp']),
        'return_url' => $returnUrl,
        'metadata' => ['order_ref' => $order['order_ref'], 'order_type' => 'cv'],
    ];
    $mode = strtoupper((string)(getenv('SASPAY_FEE_MODE') ?: ''));
    if (in_array($mode, ['ADD_ON', 'DEDUCTED'], true)) $payload['fee_charge_mode'] = $mode;
    $session = $client->createCheckout($payload);
    foreach (['id', 'checkout_url', 'status'] as $required) {
        if (!isset($session[$required]) || !is_string($session[$required]) || $session[$required] === '') throw new SasPayException('Session SasPay incomplète.');
    }
    $checkoutHost = strtolower((string)parse_url($session['checkout_url'], PHP_URL_HOST));
    if (!filter_var($session['checkout_url'], FILTER_VALIDATE_URL)
        || parse_url($session['checkout_url'], PHP_URL_SCHEME) !== 'https'
        || !in_array($checkoutHost, ['sandbox-checkout.saspay.me', 'checkout.saspay.me', 'pay.saspay.me'], true)) {
        throw new SasPayException('URL de paiement SasPay invalide.');
    }
    $stmt = $pdo->prepare("INSERT INTO saspay_payments (order_type,order_id,order_ref,return_token,checkout_session_id,checkout_url,expected_amount,currency,status,raw_create_response) VALUES ('cv',?,?,?,?,?,?,'XAF','PENDING',?)");
    $stmt->execute([(int)$order['id'], $order['order_ref'], hash('sha256', $token), $session['id'], $session['checkout_url'], $order['amount'], json_encode($session, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
    return ['checkout_url' => $session['checkout_url'], 'session_id' => $session['id'], 'return_token' => $token];
}

function saspay_mark_cv_order_paid(PDO $pdo, array $payment, array $data): bool
{
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id=? AND order_ref=? FOR UPDATE');
    $stmt->execute([(int)$payment['order_id'], $payment['order_ref']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) throw new RuntimeException('Commande SasPay introuvable.');
    if (saspay_decimal_amount($payment['expected_amount']) !== saspay_decimal_amount($order['amount']) || $payment['currency'] !== 'XAF') throw new RuntimeException('Montant local SasPay incohérent.');
    if ($order['payment_status'] === 'verified') return false;
    $transactionId = (string)($data['id'] ?? $data['transaction_id'] ?? '');
    $reference = (string)($data['reference'] ?? $data['transaction_reference'] ?? $transactionId);
    if ($transactionId === '') throw new RuntimeException('Transaction SasPay absente.');
    $pdo->prepare("UPDATE orders SET payment_status='verified',payment_method='SASPAY',transaction_number=? WHERE id=?")->execute([$reference, $order['id']]);
    $pdo->prepare('INSERT INTO revenue (order_id,amount,payment_method,created_at) SELECT ?,?,\'SASPAY\',NOW() WHERE NOT EXISTS (SELECT 1 FROM revenue WHERE order_id=?)')->execute([$order['id'], $order['amount'], $order['id']]);
    if (!empty($order['affiliate_code'])) {
        $stmt = $pdo->prepare('SELECT id FROM affiliates WHERE referral_code=?'); $stmt->execute([$order['affiliate_code']]); $affiliateId = $stmt->fetchColumn();
        if ($affiliateId) {
            $stmt = $pdo->prepare('INSERT IGNORE INTO affiliate_referrals (affiliate_id,order_id,commission_amount,status) VALUES (?,?,500,\'verified\')');
            $stmt->execute([$affiliateId, $order['id']]);
            if ($stmt->rowCount()) $pdo->prepare('UPDATE affiliates SET balance=balance+500,total_earned=total_earned+500 WHERE id=?')->execute([$affiliateId]);
        }
    }
    $pdo->prepare('UPDATE sponsorship_pool SET credits_remaining=credits_total WHERE order_id=? AND credits_remaining=0 AND credits_total>0 AND NOT EXISTS (SELECT 1 FROM sponsorship_requests r WHERE r.allocated_pool_id=sponsorship_pool.id)')->execute([$order['id']]);
    queue_order_event($pdo, 'cv', $order, 'payment_success');
    return true;
}

function saspay_apply_success(PDO $pdo, array $data, string $raw = ''): array
{
    $transactionId = (string)($data['id'] ?? $data['transaction_id'] ?? '');
    $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
    $orderRef = (string)($metadata['order_ref'] ?? '');
    $payment = null;
    if ($orderRef !== '') {
        $stmt = $pdo->prepare('SELECT * FROM saspay_payments WHERE order_ref=? FOR UPDATE'); $stmt->execute([$orderRef]); $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$payment && $transactionId !== '') {
        $stmt = $pdo->prepare('SELECT * FROM saspay_payments WHERE transaction_id=? FOR UPDATE'); $stmt->execute([$transactionId]); $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$payment) throw new RuntimeException('Aucun paiement local ne correspond au webhook SasPay.');
    $amount = saspay_decimal_amount($data['requested_amount'] ?? $data['amount'] ?? $data['net_amount'] ?? '');
    $currency = (string)($data['currency'] ?? '');
    $status = strtoupper((string)($data['status'] ?? ''));
    if ($status !== 'SUCCESS' || $currency !== $payment['currency'] || $amount !== saspay_decimal_amount($payment['expected_amount'])) throw new RuntimeException('Le statut, le montant ou la devise SasPay ne correspond pas.');
    $changed = $payment['status'] !== 'SUCCESS' ? saspay_mark_cv_order_paid($pdo, $payment, $data) : false;
    $pdo->prepare("UPDATE saspay_payments SET status='SUCCESS',transaction_id=?,transaction_reference=?,raw_webhook=?,paid_at=COALESCE(paid_at,NOW()),updated_at=NOW() WHERE id=?")
        ->execute([$transactionId, (string)($data['reference'] ?? $data['transaction_reference'] ?? ''), $raw, $payment['id']]);
    return ['payment_id' => (int)$payment['id'], 'order_id' => (int)$payment['order_id'], 'changed' => $changed];
}

/** Record a failed/cancelled checkout without ever overriding a successful payment. */
function saspay_apply_failure(PDO $pdo, array $data, string $event, string $raw = ''): array
{
    $transactionId = (string)($data['id'] ?? $data['transaction_id'] ?? '');
    $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
    $orderRef = (string)($metadata['order_ref'] ?? '');
    $payment = null;
    $checkoutSessionId = (string)($metadata['checkout_session_id'] ?? '');
    if ($checkoutSessionId !== '') {
        $stmt = $pdo->prepare('SELECT * FROM saspay_payments WHERE checkout_session_id=? FOR UPDATE');
        $stmt->execute([$checkoutSessionId]); $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$payment && $orderRef !== '') {
        $stmt = $pdo->prepare('SELECT * FROM saspay_payments WHERE order_ref=? ORDER BY id DESC LIMIT 1 FOR UPDATE');
        $stmt->execute([$orderRef]); $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$payment && $transactionId !== '') {
        $stmt = $pdo->prepare('SELECT * FROM saspay_payments WHERE transaction_id=? FOR UPDATE');
        $stmt->execute([$transactionId]); $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$payment) throw new RuntimeException('Aucun paiement local ne correspond à l’échec SasPay.');

    if (in_array($payment['status'], ['SUCCESS','REVIEW'], true)) return ['payment_id'=>(int)$payment['id'],'changed'=>false,'status'=>$payment['status']];
    $newStatus = $event === 'transaction.cancelled' ? 'CANCELLED' : 'FAILED';
    $pdo->prepare('UPDATE saspay_payments SET status=?,transaction_id=COALESCE(NULLIF(?,\'\'),transaction_id),raw_webhook=?,updated_at=NOW() WHERE id=? AND status NOT IN (\'SUCCESS\',\'REVIEW\')')
        ->execute([$newStatus, $transactionId, $raw, $payment['id']]);

    // Keep the order retryable when another checkout session is still open.
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM saspay_payments WHERE order_type='cv' AND order_id=? AND status='PENDING'");
    $stmt->execute([(int)$payment['order_id']]);
    $hasPending = (int)$stmt->fetchColumn() > 0;
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id=? AND order_ref=? FOR UPDATE');
    $stmt->execute([(int)$payment['order_id'], $payment['order_ref']]); $order = $stmt->fetch(PDO::FETCH_ASSOC);
    $changed = false;
    if ($order && $order['payment_status'] !== 'verified' && !$hasPending) {
        $stmt = $pdo->prepare("UPDATE orders SET payment_status='failed' WHERE id=? AND payment_status='pending'");
        $stmt->execute([$order['id']]);
        $changed = $stmt->rowCount() > 0;
        $reason = trim((string)($data['failure_reason'] ?? $data['message'] ?? $data['reason'] ?? ''));
        if ($reason === '') $reason = $newStatus === 'CANCELLED' ? 'Le paiement a été annulé.' : 'SasPay ou l’opérateur a refusé le paiement; la raison détaillée n’a pas été fournie.';
        $order['payment_failure_reason'] = $reason;
        queue_order_event($pdo, 'cv', $order, 'payment_failed_customer');
        $body = "Échec de paiement SasPay\nCommande : {$order['order_ref']}\nClient : {$order['name']} ({$order['email']})\nMontant : " . number_format((float)$order['amount'], 0, ',', ' ') . " FCFA\nStatut : $newStatus\nMotif opérateur : $reason\nCommande admin : " . rtrim(getenv('MONCV_BASE_URL') ?: 'https://moncvpro.hiremeguide.com', '/') . '/admin/order-details.php?id=' . (int)$order['id'];
        queue_transactional_notification($pdo, 'cv', (int)$order['id'], 'payment_failed_admin', 'email', getenv('ORDER_ADMIN_EMAIL') ?: 'admin@hiremegroup.com', 'Échec de paiement ' . $order['order_ref'] . ' | MonCVPro', $body);
        $changed = true;
    }
    return ['payment_id'=>(int)$payment['id'],'order_id'=>(int)$payment['order_id'],'changed'=>$changed,'status'=>$newStatus];
}
