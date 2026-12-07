<?php
// Meta Conversions API: sends a verified Magic Box Purchase from the server.
// Requires META_CAPI_TOKEN in .env (generated in Events Manager > Pixel > Settings).
// Never throws: tracking must not block an order.
function mb_capi_purchase(array $order): void {
    $token = getenv('META_CAPI_TOKEN') ?: '';
    $pixel = getenv('META_CAPI_PIXEL_ID') ?: '2037366346879762';
    if ($token === '' || empty($order['reference'])) return;
    try {
        $user = [];
        $email = strtolower(trim((string)($order['email'] ?? '')));
        if ($email !== '') $user['em'] = [hash('sha256', $email)];
        $phone = preg_replace('/\D+/', '', (string)($order['phone'] ?? ''));
        if ($phone !== '') $user['ph'] = [hash('sha256', $phone)];
        $user['external_id'] = [hash('sha256', 'mb-' . $order['reference'])];
        // Browser identifiers only when the buyer's own browser triggered the check.
        if (!empty($_COOKIE['_fbp'])) {
            $user['fbp'] = (string)$_COOKIE['_fbp'];
            if (!empty($_COOKIE['_fbc'])) $user['fbc'] = (string)$_COOKIE['_fbc'];
            if (!empty($_SERVER['REMOTE_ADDR'])) $user['client_ip_address'] = (string)$_SERVER['REMOTE_ADDR'];
            if (!empty($_SERVER['HTTP_USER_AGENT'])) $user['client_user_agent'] = substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 500);
        }
        $event = [
            'event_name' => 'Purchase',
            'event_time' => time(),
            'event_id' => 'mb-' . $order['reference'],          // same ID as the browser Purchase: Meta deduplicates
            'action_source' => 'website',
            'event_source_url' => 'https://moncvpro.hiremeguide.com/magic-box/success',
            'user_data' => $user,
            'custom_data' => ['currency' => 'XAF', 'value' => (int)($order['amount'] ?? 0), 'content_name' => 'HireMe Magic Box', 'content_type' => 'product', 'num_items' => 1],
        ];
        $body = ['data' => json_encode([$event]), 'access_token' => $token];
        $testCode = getenv('META_CAPI_TEST_CODE') ?: '';
        if ($testCode !== '') $body['test_event_code'] = $testCode;
        $ch = curl_init('https://graph.facebook.com/v21.0/' . rawurlencode($pixel) . '/events');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($body), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4]);
        $raw = curl_exec($ch); $status = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($raw === false || $status < 200 || $status >= 300) error_log('Magic Box CAPI Purchase failed HTTP ' . (int)$status);
    } catch (Throwable $e) { error_log('Magic Box CAPI Purchase error'); }
}
