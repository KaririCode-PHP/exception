<?php

declare(strict_types=1);

namespace KaririCode\Exception;

use KaririCode\Contract\Exception\DeadlineExceeded;
use Throwable;

/**
 * Base of a component's DeadlineExceeded failures: an operation did not
 * finish within its time limit. It extends SPL's \RuntimeException and
 * implements DeadlineExceeded, a subfamily of Runtime, so a catch of
 * Runtime still catches it.
 *
 * Preconditions: a subclass passes a case of its component's ErrorCode and
 * a message that names the operation and the limit, never a connection
 * string (E-047). The operation may have taken effect: repeat only what is
 * idempotent.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Exception\DeadlineExceeded;
 * use KaririCode\Exception\DeadlineExceededException;
 *
 * final class LedgerTimedOutException extends DeadlineExceededException
 * {
 *     private function __construct()
 *     {
 *         parent::__construct(InvoiceCode::LedgerTimedOut, 'The ledger did not answer within its time limit.');
 *     }
 *
 *     public static function afterLimit(): self
 *     {
 *         return new self();
 *     }
 * }
 *
 * assert((new \ReflectionClass(LedgerTimedOutException::class))->getConstructor()->isPrivate());
 *
 * $e = LedgerTimedOutException::afterLimit();
 *
 * assert($e instanceof DeadlineExceeded && $e instanceof \KaririCode\Contract\Exception\Runtime);
 * assert($e->getCode() === 7280);
 * ```
 *
 * Every edge answers it as Specification ADR-001 sets: HTTP 504, gRPC
 * DEADLINE_EXCEEDED, with a generic text for the caller.
 *
 * References: kariricode/contract Exception\DeadlineExceeded and its
 * ADR-011; KaririCode Specification ADR-001; RFC 9110 §15.6.5.
 *
 * @api
 * @see https://www.rfc-editor.org/rfc/rfc9110#section-15.6.5
 */
abstract class DeadlineExceededException extends \RuntimeException implements DeadlineExceeded
{
    use CarriesErrorCode {
        CarriesErrorCode::__construct as private carry;
    }

    /** Declared here so analysers see $errorCode set for every subclass. */
    public function __construct(ErrorCode $errorCode, string $message, ?Throwable $previous = null)
    {
        $this->carry(errorCode: $errorCode, message: $message, previous: $previous);
    }
}
