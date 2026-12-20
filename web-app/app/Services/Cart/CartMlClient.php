<?php

namespace App\Services\Cart;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class CartMlClient
{
    public function health(): array
    {
        return $this->decode($this->request()->get($this->endpoint('/health')));
    }

    public function train(array $payload, ?string $requestId = null): array
    {
        return $this->decode($this->request($requestId)->post($this->endpoint('/api/v1/cart/train'), $payload));
    }

    public function predict(array $payload, ?string $requestId = null): array
    {
        return $this->decode($this->request($requestId)->post($this->endpoint('/api/v1/cart/predict'), $payload));
    }

    private function request(?string $requestId = null): PendingRequest
    {
        $key = (string) config('services.cart_ml.key');
        $timeout = (int) config('services.cart_ml.timeout', 10);

        return Http::acceptJson()
            ->asJson()
            ->timeout($timeout > 0 ? $timeout : 10)
            ->withHeaders([
                'X-API-Key' => $key,
                'X-Request-Id' => $requestId ?: (string) Str::uuid(),
            ]);
    }

    private function endpoint(string $path): string
    {
        $base = rtrim((string) config('services.cart_ml.url', 'http://127.0.0.1:8001'), '/');

        return $base.'/'.ltrim($path, '/');
    }

    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $message = $response->json('message') ?: $response->body();

            throw new RuntimeException('CART ML request failed (HTTP '.$response->status().'): '.$message);
        }

        $data = $response->json();

        return is_array($data) ? $data : ['data' => $data];
    }
}
