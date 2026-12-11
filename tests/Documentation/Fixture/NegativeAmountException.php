<?php

declare(strict_types=1);

use KaririCode\Exception\ValidationException;

/** The README's Validation failure: an invoice amount below zero. */
final class NegativeAmountException extends ValidationException
{
    public static function belowZero(): self
    {
        return new self(InvoiceCode::AmountBelowZero, 'An invoice amount cannot be negative.');
    }
}
