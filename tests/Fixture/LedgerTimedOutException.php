<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

use KaririCode\Exception\DeadlineExceededException;

/** Fixture: a DeadlineExceeded failure. Example: `throw LedgerTimedOutException::afterLimit();` */
final class LedgerTimedOutException extends DeadlineExceededException
{
    public static function afterLimit(): self
    {
        return new self(InvoiceCode::LedgerTimedOut, 'The ledger did not answer within its time limit.');
    }
}
