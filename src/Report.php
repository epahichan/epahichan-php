<?php

namespace Epahichan;

/** ok is the only thing a server has to read; reason says why it is false. */
final class Report
{
    public function __construct(public readonly bool $ok, public readonly ?string $reason, public readonly array $signatures) {}
}
