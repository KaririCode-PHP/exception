<?php

declare(strict_types=1);

use KaririCode\Exception\NotFoundException;

/** The README's NotFound failure: no invoice has the number asked for. */
final class InvoiceNotFoundException extends NotFoundException
{
    public static function forNumber(): self
    {
        return new self(InvoiceCode::InvoiceMissing, 'No invoice has that number.');
    }
}
