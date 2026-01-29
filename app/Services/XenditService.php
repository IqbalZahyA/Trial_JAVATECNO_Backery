<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class XenditService
{
    private string $secretKey;
    private string $apiVersion;
    private string $baseUrl;

    public function __construct()
    {
        // Debug: Log what we're reading
        \Illuminate\Support\Facades\Log::debug('XenditService debug', [
            'env_key' => env('XENDIT_SECRET_KEY', 'NOT_FOUND'),
            'config_secret_key' => config('xendit.secret_key', 'NOT_FOUND'),
            'config_api_version' => config('xendit.api_version', 'NOT_FOUND'),
            'config_base_url' => config('xendit.base_url', 'NOT_FOUND'),
            'full_xendit_config' => config('xendit', []),
        ]);

        // Try to get from config, fallback to env
        $this->secretKey  = (string) (config('xendit.secret_key') ?: env('XENDIT_SECRET_KEY', ''));
        $this->apiVersion = (string) (config('xendit.api_version') ?: env('XENDIT_API_VERSION', '2024-11-11'));
        $this->baseUrl    = (string) (config('xendit.base_url') ?: env('XENDIT_BASE_URL', 'https://api.xendit.co'));

        if ($this->secretKey === '') {
            throw new RuntimeException('XENDIT_SECRET_KEY belum diset.');
        }
    }

    private function client()
    {
        return Http::withBasicAuth($this->secretKey, '')
            ->withHeaders([
                'api-version'  => $this->apiVersion,
                'accept'       => 'application/json',
                'content-type' => 'application/json',
            ])
            ->timeout(30);
    }

    public function createPaymentRequest(array $payload, ?string $idempotencyKey = null): array
    {
        $req = $this->client();

        if ($idempotencyKey) {
            $req = $req->withHeaders(['x-idempotency-key' => $idempotencyKey]);
        }

        $resp = $req->post($this->baseUrl . '/v3/payment_requests', $payload);

        if (!$resp->successful()) {
            throw new RuntimeException("Xendit createPaymentRequest failed: {$resp->status()} {$resp->body()}");
        }

        $json = $resp->json();
        return is_array($json) ? $json : [];
    }

    public function getPaymentRequest(string $paymentRequestId): array
    {
        $resp = $this->client()->get($this->baseUrl . '/v3/payment_requests/' . urlencode($paymentRequestId));

        if (!$resp->successful()) {
            throw new RuntimeException("Xendit getPaymentRequest failed: {$resp->status()} {$resp->body()}");
        }

        $json = $resp->json();
        return is_array($json) ? $json : [];
    }
}
