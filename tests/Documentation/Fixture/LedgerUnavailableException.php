<?php

declare(strict_types=1);

use KaririCode\Exception\RuntimeException;

/** The README's Runtime failure: the ledger store cannot be reached. */
final class LedgerUnavailableException extends RuntimeException
{
    private function __construct(string $rule, \Throwable $previous)
    {
        parent::__construct(errorCode: InvoiceCode::LedgerUnreachable, message: $rule, previous: $previous);
    }

    public static function unreachable(\Throwable $previous): self
    {
        return new self('The ledger store is unreachable.', $previous);
    }
}
