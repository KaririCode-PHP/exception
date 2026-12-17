<?php

declare(strict_types=1);

use KaririCode\Exception\NotFoundException;

/** The README's NotFound failure: no invoice has the number asked for. */
final class InvoiceNotFoundException extends NotFoundException
{
    private function __construct(string $rule)
    {
        parent::__construct(errorCode: InvoiceCode::InvoiceMissing, message: $rule);
    }

    public static function forNumber(): self
    {
        return new self('No invoice has that number.');
    }
}
