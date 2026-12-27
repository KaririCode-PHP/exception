<?php

declare(strict_types=1);

namespace KaririCode\Exception;

use KaririCode\Contract\Exception\Conflict;
use Throwable;

/**
 * Base of a component's Conflict failures: the operation lost a race with
 * another writer, and reading the current state again may let it succeed.
 * It extends SPL's \RuntimeException and implements Conflict, a subfamily
 * of Runtime, so a catch of Runtime still catches it.
 *
 * Preconditions: a subclass passes a case of its component's ErrorCode and
 * a message that names the resource, not its data (E-047). A component
 * whose callers must handle the conflict on every call returns a result
 * instead (Spec 4.6.1 §8.1).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Exception\Conflict;
 * use KaririCode\Exception\ConflictException;
 *
 * final class InvoiceChangedException extends ConflictException
 * {
 *     private function __construct()
 *     {
 *         parent::__construct(InvoiceCode::InvoiceChanged, 'The invoice changed after it was read.');
 *     }
 *
 *     public static function sinceRead(): self
 *     {
 *         return new self();
 *     }
 * }
 *
 * assert((new \ReflectionClass(InvoiceChangedException::class))->getConstructor()->isPrivate());
 *
 * $e = InvoiceChangedException::sinceRead();
 *
 * assert($e instanceof Conflict && $e instanceof \KaririCode\Contract\Exception\Runtime);
 * assert($e->getCode() === 7270);
 * ```
 *
 * Every edge answers it as Specification ADR-001 sets: HTTP 409, gRPC
 * ABORTED; a queue retries the job with backoff.
 *
 * References: kariricode/contract Exception\Conflict and its ADR-011;
 * KaririCode Specification ADR-001; RFC 9110 §15.5.10.
 *
 * @api
 * @see https://www.rfc-editor.org/rfc/rfc9110#section-15.5.10
 */
abstract class ConflictException extends \RuntimeException implements Conflict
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
