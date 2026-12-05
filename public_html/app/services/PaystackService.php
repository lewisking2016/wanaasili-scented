<?php
declare(strict_types=1);

class PaystackService
{
    private const BASE_URL = 'https://api.paystack.co';

    public static function isConfigured(): bool
    {
        return env_val('PAYSTACK_SECRET_KEY') !== '' && env_val('PAYSTACK_PUBLIC_KEY') !== '';
    }

    /**
     * Initialize a Paystack transaction (KES or USD, amount in minor units: kobo/cents).
     */
    public static function initialize(string $email, int $amountMinor, string $currency, string $reference, string $callbackUrl): array
    {
        $secret = env_val('PAYSTACK_SECRET_KEY');
        if ($secret === '') {
            return [
                'ok'      => true,
                'mode'    => 'sandbox_pending',
                'message' => 'Paystack keys not yet configured; order saved as PENDING.',
            ];
        }

        $payload = json_encode([
            'email'        => $email,
            'amount'       => $amountMinor,
            'currency'     => $currency,
            'reference'    => $reference,
            'callback_url' => $callbackUrl,
        ]);

        $ch = curl_init(self::BASE_URL . '/transaction/initialize');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $secret,
                'Content-Type: application/json',
            ],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => 'Payment gateway connection error: ' . $err];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['status']) || empty($decoded['data']['authorization_url'])) {
            return ['ok' => false, 'error' => $decoded['message'] ?? 'Paystack initialization failed.'];
        }

        return [
            'ok'                => true,
            'mode'              => 'paystack',
            'authorization_url' => $decoded['data']['authorization_url'],
            'access_code'       => $decoded['data']['access_code'] ?? '',
            'reference'         => $reference,
        ];
    }

    public static function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = env_val('PAYSTACK_SECRET_KEY');
        if ($secret === '' || !$signatureHeader) {
            return false;
        }
        $expected = hash_hmac('sha512', $rawBody, $secret);
        return hash_equals($expected, $signatureHeader);
    }
}
