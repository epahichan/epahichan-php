<?php

namespace Epahichan;

/**
 * Asks a person to sign a PDF with the certificate in their ePahichan app. Their key never leaves their phone.
 *
 *     $client = new \Epahichan\Client('sk_test_...');
 *     $request = $client->signingRequests->create(
 *         signer: ['name' => 'Sita Sharma', 'email' => 'sita@example.com'], document: $pdf, name: 'Loan agreement');
 */
class Client
{
    public readonly Files $files;
    public readonly SigningRequests $signingRequests;

    public function __construct(private readonly string $secretKey, private readonly string $apiBase = 'https://api.epahichan.com', private readonly int $timeout = 30)
    {
        if (!preg_match('/^sk_(test|live)_/', $secretKey)) {
            throw new EpahichanException('secret_key_required', 'Give a secret key (sk_test_... or sk_live_...).');
        }
        $this->files = new Files($this);
        $this->signingRequests = new SigningRequests($this);
    }

    /** @internal */
    public function send(string $method, string $path, ?string $body = null, ?string $contentType = null, ?string $idempotencyKey = null): string
    {
        $headers = ['Authorization: Bearer ' . $this->secretKey, 'User-Agent: epahichan-php/0.2.0', 'Expect:'];
        if ($contentType !== null) {
            $headers[] = 'Content-Type: ' . $contentType;
        }
        if ($method === 'POST') {
            $headers[] = 'Idempotency-Key: ' . ($idempotencyKey ?? bin2hex(random_bytes(16)));
        }
        for ($attempt = 0; ; $attempt++) {
            $curl = curl_init(rtrim($this->apiBase, '/') . $path);
            curl_setopt_array($curl, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $this->timeout]);
            if ($method === 'POST') {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $body ?? '');
            }
            $answer = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $failure = curl_error($curl);
            curl_close($curl);
            if (($answer === false || $status === 429 || $status >= 500) && $attempt < 2) {
                usleep(500_000 << $attempt);
                continue;
            }
            if ($answer === false) {
                throw new EpahichanException('network_error', 'Could not reach ePahichan: ' . $failure);
            }
            if ($status < 300) {
                return $answer;
            }
            $error = json_decode($answer, true)['error'] ?? [];
            throw new EpahichanException($error['code'] ?? 'http_error', $error['message'] ?? "ePahichan answered $status.", $status);
        }
    }

    /** @internal */
    public function json(string $method, string $path, ?string $body = null, ?string $contentType = null, ?string $idempotencyKey = null): array
    {
        return json_decode($this->send($method, $path, $body, $contentType, $idempotencyKey), true, 512, JSON_THROW_ON_ERROR);
    }
}
