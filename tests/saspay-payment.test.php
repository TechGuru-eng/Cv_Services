<?php
require __DIR__ . '/../includes/saspay-payment.php';

function spcheck(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
    echo "PASS: $message\n";
}

$raw = '{"event":"transaction.success","data":{"id":"abc"}}';
$timestamp = (string)time();
$secret = 'webhook-test-secret';
$signature = hash_hmac('sha256', $timestamp . '.' . $raw, $secret);

spcheck(saspay_webhook_signature_valid($raw, $signature, $timestamp, $secret), 'valid webhook signature');
spcheck(!saspay_webhook_signature_valid($raw . ' ', $signature, $timestamp, $secret), 'tampered body rejected');
spcheck(!saspay_webhook_signature_valid($raw, str_repeat('0', 64), $timestamp, $secret), 'incorrect signature rejected');
spcheck(!saspay_webhook_signature_valid($raw, $signature, (string)(time() - 301), $secret), 'stale webhook rejected');
spcheck(!saspay_webhook_signature_valid($raw, $signature, $timestamp, ''), 'missing secret rejected');

try {
    new SasPayClient('invalid-key');
    spcheck(false, 'invalid API key rejected');
} catch (SasPayException) {
    spcheck(true, 'invalid API key rejected');
}

echo "SasPay unit tests completed.\n";
