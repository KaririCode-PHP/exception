<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

use KaririCode\Exception\ResourceExhaustedException;

/** Fixture: a ResourceExhausted failure. Example: `throw QuotaUsedUpException::forTheMinute(12);` */
final class QuotaUsedUpException extends ResourceExhaustedException
{
    public static function forTheMinute(?int $secondsLeft): self
    {
        return new self(InvoiceCode::QuotaUsedUp, 'The invoice quota of the minute is used up.', $secondsLeft, new \RuntimeException('counter at 60'));
    }
}
