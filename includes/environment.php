<?php
// Process environment wins over the private, git-ignored local configuration.
$path = dirname(__DIR__) . '/.env';
$lines = is_file($path) ? @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
if (is_array($lines)) {
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $existing = getenv($key);
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key) || ($existing !== false && trim((string)$existing) !== '')) continue;
        $value = trim($value);
        if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) $value = substr($value, 1, -1);
        putenv($key . '=' . $value);
    }
}

// Provider-specific secrets may be deployed independently on shared hosting.
// Apache denies every .env.* file, and this late file intentionally overrides
// only the keys it contains without replacing the site's main private config.
$providerPath = dirname(__DIR__) . '/.env.saspay';
$providerLines = is_file($providerPath) ? @file($providerPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
if (is_array($providerLines)) {
    foreach ($providerLines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if (!preg_match('/^(?:APP_URL|MONCV_BASE_URL|SASPAY_BASE_URL|SASPAY_API_KEY|SASPAY_WEBHOOK_SECRET|SASPAY_FEE_MODE)$/', $key)) continue;
        $value = trim($value);
        if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) $value = substr($value, 1, -1);
        putenv($key . '=' . $value);
    }
}
