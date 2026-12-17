<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CryptoService
{
    /** @param array<string, mixed> $payload */
    public function sign(array $payload): array
    {
        return $this->post('/sign', ['payload' => $payload]);
    }

    /** @param array<string, mixed> $payload */
    public function verify(array $payload, string $signatureHex): array
    {
        return $this->post('/verify', [
            'payload' => $payload,
            'signature_hex' => $signatureHex,
        ]);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function post(string $path, array $body): array
    {
        $baseUrl = rtrim((string) config('services.crypto.url', 'http://127.0.0.1:8090'), '/');
        $timeout = (int) config('services.crypto.timeout', 5);

        try {
            $response = Http::timeout($timeout)->acceptJson()->post($baseUrl.$path, $body);
            $response->throw();
            $json = $response->json();

            if (! is_array($json)) {
                throw new RuntimeException('Réponse invalide du service cryptographique Python.');
            }

            return $json;
        } catch (ConnectionException|RequestException $exception) {
            throw new RuntimeException(
                'Service cryptographique Python indisponible : vérifiez que services/crypto/app.py est démarré.',
                503,
                $exception,
            );
        }
    }
}
