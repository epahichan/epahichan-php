<?php

namespace Epahichan;

/** What the API (or this library) refused. errorCode is stable: branch on it. */
class EpahichanException extends \RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message, public readonly ?int $status = null)
    {
        parent::__construct($message);
    }
}
