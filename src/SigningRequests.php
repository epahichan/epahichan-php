<?php

namespace Epahichan;

class SigningRequests
{
    private const INLINE_BYTES = 10 * 1024 * 1024;

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Asks the person to sign on their phone.
     *
     * @param array{name: string, email?: string, phone?: string} $signer  the person's ePahichan account
     * @param string|null $document  the PDF's bytes, or give $file from files->upload
     * @param array|null $signature  page, x, y, width, height in points; page -1 is the last
     */
    public function create(array $signer, ?string $document = null, ?string $file = null, string $name = 'Document', ?array $signature = null, ?string $reference = null, ?array $metadata = null, ?int $expiresIn = null, bool $redact = false, ?string $idempotencyKey = null): array
    {
        if (($document === null) === ($file === null)) {
            throw new EpahichanException('parameter_invalid', 'Give the PDF as document or as file, one of the two.');
        }
        $key = $idempotencyKey ?? bin2hex(random_bytes(16));
        if ($document !== null && strlen($document) > self::INLINE_BYTES) {
            $file = $this->client->files->upload($document, "$key:file")['id'];
            $document = null;
        }
        $one = ['name' => $name, 'signature' => $signature ?? ['page' => -1, 'width' => 180, 'height' => 60]];
        $one += $file !== null ? ['file' => $file] : ['document' => base64_encode($document)];
        $body = ['signer' => $signer, 'documents' => [$one], 'signature_mode' => 'own_certificate']
            + array_filter(['reference' => $reference, 'metadata' => $metadata, 'expires_in' => $expiresIn, 'redact' => $redact ?: null], fn ($v) => $v !== null);
        return $this->client->json('POST', '/v1/signing-requests', json_encode($body, JSON_THROW_ON_ERROR), 'application/json', $key);
    }

    public function get(string $id): array
    {
        return $this->client->json('GET', '/v1/signing-requests/' . rawurlencode($id));
    }

    public function cancel(string $id): array
    {
        return $this->client->json('POST', '/v1/signing-requests/' . rawurlencode($id) . '/cancel');
    }

    /** One page, newest first: ['data' => [...], 'next_cursor' => ...]. */
    public function list(array $filters = []): array
    {
        return $this->client->json('GET', '/v1/signing-requests?' . http_build_query($filters));
    }

    /** The PDF: signed once the request is completed. */
    public function download(string $id, string $documentId): string
    {
        return $this->client->send('GET', '/v1/signing-requests/' . rawurlencode($id) . '/documents/' . rawurlencode($documentId) . '/content');
    }
}
