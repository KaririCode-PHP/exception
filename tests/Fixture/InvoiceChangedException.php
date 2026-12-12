<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

use KaririCode\Exception\ConflictException;

/** Fixture: a Conflict failure. Example: `throw InvoiceChangedException::sinceRead();` */
final class InvoiceChangedException extends ConflictException
{
    public static function sinceRead(): self
    {
        return new self(InvoiceCode::InvoiceChanged, 'The invoice changed after it was read.');
    }
}
