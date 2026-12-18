<?php

namespace Epahichan;

class Files
{
    public function __construct(private readonly Client $client)
    {
    }

    public function upload(string $pdf, ?string $idempotencyKey = null): array
    {
        return $this->client->json('POST', '/v1/files', $pdf, 'application/pdf', $idempotencyKey);
    }
}
