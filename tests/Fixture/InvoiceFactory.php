<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

/** A static method outside the exception's hierarchy: not a named constructor. */
final class InvoiceFactory
{
    public static function negativeAmount(): NegativeAmountException
    {
        return new NegativeAmountException(InvoiceCode::AmountBelowZero, 'Built elsewhere.');
    }
}
