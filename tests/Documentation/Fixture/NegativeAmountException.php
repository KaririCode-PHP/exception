<?php

declare(strict_types=1);

use KaririCode\Exception\ValidationException;

/** The README's Validation failure: an invoice amount below zero. */
final class NegativeAmountException extends ValidationException
{
    private function __construct(string $rule)
    {
        parent::__construct(errorCode: InvoiceCode::AmountBelowZero, message: $rule);
    }

    public static function belowZero(): self
    {
        return new self('An invoice amount cannot be negative.');
    }
}
