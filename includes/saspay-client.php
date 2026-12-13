<?php
require_once __DIR__ . '/environment.php';

final class SasPayException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 0, public readonly ?string $apiCode = null)
    {
        parent::__construct($message);
    }
}

final class SasPayClient
{
    private string $baseUrl;

    public function __construct(private readonly string $apiKey, ?string $baseUrl = null)
    {
        if ($apiKey === '' || !preg_match('/^sk_(?:test|live)_/', $apiKey)) {
            throw new SasPayException('Clé API SasPay absente ou invalide.');
        }
        $defaultBaseUrl = str_starts_with($apiKey, 'sk_test_')
            ? 'https://sandbox-api.saspay.me/api/v1'
            : 'https://api.saspay.me/api/v1';
        $this->baseUrl = rtrim($baseUrl ?: (getenv('SASPAY_BASE_URL') ?: $defaultBaseUrl), '/');

        $host = strtolower((string)parse_url($this->baseUrl, PHP_URL_HOST));
        if (($host === 'sandbox-api.saspay.me') !== str_starts_with($apiKey, 'sk_test_')) {
            throw new SasPayException('La clé SasPay et l’environnement API ne correspondent pas.');
        }
    }

    public static function fromEnvironment(): self
    {
        return new self((string)(getenv('SASPAY_API_KEY') ?: ''));
    }

    public function createCheckout(array $payload): array
    {
        return $this->request('POST', '/checkout-sessions/', $payload);
    }

    public function checkoutStatus(string $sessionId): array
    {
        $this->assertUuid($sessionId);
        return $this->request('GET', '/checkout-sessions/' . rawurlencode($sessionId) . '/status/');
    }

    public function cancelCheckout(string $sessionId): array
    {
        $this->assertUuid($sessionId);
        return $this->request('POST', '/checkout-sessions/' . rawurlencode($sessionId) . '/cancel/', []);
    }

    public function verifyPayment(string $paymentId): array
    {
        $this->assertUuid($paymentId);
        return $this->request('GET', '/payments/' . rawurlencode($paymentId) . '/verify/');
    }

    private function assertUuid(string $id): void
    {
        if (!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[1-8][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/i', $id)) {
            throw new InvalidArgumentException('Identifiant SasPay invalide.');
        }
    }

    private function request(string $method, string $path, ?array $payload = null): array
    {
        $ch = curl_init($this->baseUrl . $path);
        $headers = ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($payload !== null) {
            $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $error !== '') throw new SasPayException('SasPay est momentanément indisponible. Réessayez.', $status);
        try { $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR); }
        catch (JsonException) { throw new SasPayException('Réponse SasPay invalide.', $status); }
        if (!is_array($decoded)) throw new SasPayException('Réponse SasPay invalide.', $status);
        if ($status < 200 || $status >= 300 || ($decoded['success'] ?? true) === false) {
            $errorData = $decoded['error'] ?? $decoded;
            $message = is_array($errorData) ? (string)($errorData['message'] ?? '') : '';
            if ($message === '' && is_array($errorData)) {
                foreach ($errorData as $field => $messages) {
                    $first = is_array($messages) ? reset($messages) : $messages;
                    if (is_scalar($first) && trim((string)$first) !== '') {
                        $message = ucfirst((string)$field) . ' : ' . trim((string)$first);
                        break;
                    }
                }
            }
            if ($message === '') $message = 'Paiement SasPay refusé.';
            $code = is_array($errorData) ? ($errorData['code'] ?? null) : null;
            throw new SasPayException($message, $status, is_string($code) ? $code : null);
        }
        $data = $decoded['data'] ?? $decoded;
        if (!is_array($data)) throw new SasPayException('Données SasPay invalides.', $status);
        return $data;
    }
}
