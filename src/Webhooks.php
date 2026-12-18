<?php

namespace Epahichan;

/** Checks that a webhook came from ePahichan. */
class Webhooks
{
    /**
     * The event in $body, once the ePahichan-Signature header (t=unix,v1=hex) checks out.
     * Pass the body exactly as received.
     */
    public static function verify(string $body, ?string $signature, string $secret, int $tolerance = 300): array
    {
        $parts = [];
        foreach (explode(',', $signature ?? '') as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$k] = $v;
        }
        $stamp = $parts['t'] ?? '';
        $given = $parts['v1'] ?? '';
        if (!ctype_digit($stamp) || $given === '') {
            throw new EpahichanException('signature_malformed', 'The ePahichan-Signature header is not t=...,v1=...');
        }
        if (abs(time() - (int) $stamp) > $tolerance) {
            throw new EpahichanException('signature_expired', 'The signature is too old or from the future. Check your clock.');
        }
        if (!hash_equals(hash_hmac('sha256', "$stamp.$body", $secret), $given)) {
            throw new EpahichanException('signature_mismatch', 'The signature does not match. Check the secret and the body.');
        }
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }
}
