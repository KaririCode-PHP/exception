<?php

declare(strict_types=1);

use KaririCode\Exception\RuntimeException;

/** The README's Runtime failure: the ledger store cannot be reached. */
final class LedgerUnavailableException extends RuntimeException
{
    public static function unreachable(\Throwable $previous): self
    {
        return new self(InvoiceCode::LedgerUnreachable, 'The ledger store is unreachable.', $previous);
    }
}
