<?php

declare(strict_types=1);

namespace KaririCode\Exception;

use KaririCode\Contract\Exception\ResourceExhausted;
use Throwable;

/**
 * Base of a component's ResourceExhausted failures: a quota or limit set
 * for the caller is used up, and the same call may succeed after a delay.
 * It extends SPL's \RuntimeException and implements ResourceExhausted, a
 * subfamily of Runtime, so a catch of Runtime still catches it.
 *
 * Preconditions: a subclass passes a case of its component's ErrorCode, a
 * message that names the limit, not the caller (E-047), and the delay in
 * whole seconds when the limit knows it; a delay below 1 is kept as 1, and
 * null means unknown. Capacity the server lacks is a Runtime failure.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Exception\ResourceExhausted;
 * use KaririCode\Exception\ResourceExhaustedException;
 *
 * final class QuotaUsedUpException extends ResourceExhaustedException
 * {
 *     private function __construct(int $secondsLeft)
 *     {
 *         parent::__construct(InvoiceCode::QuotaUsedUp, 'The invoice quota of the minute is used up.', $secondsLeft);
 *     }
 *
 *     public static function forTheMinute(int $secondsLeft): self
 *     {
 *         return new self($secondsLeft);
 *     }
 * }
 *
 * assert((new \ReflectionClass(QuotaUsedUpException::class))->getConstructor()->isPrivate());
 *
 * $e = QuotaUsedUpException::forTheMinute(12);
 *
 * assert($e instanceof ResourceExhausted && $e->retryAfterSeconds === 12);
 * assert(QuotaUsedUpException::forTheMinute(0)->retryAfterSeconds === 1);
 * ```
 *
 * Every edge answers it as Specification ADR-001 sets: HTTP 429 with
 * Retry-After, gRPC RESOURCE_EXHAUSTED.
 *
 * References: kariricode/contract Exception\ResourceExhausted and its
 * ADR-011; KaririCode Specification ADR-001; RFC 6585 §4; RFC 9110
 * §10.2.3.
 *
 * @api
 * @see https://www.rfc-editor.org/rfc/rfc6585#section-4
 */
abstract class ResourceExhaustedException extends \RuntimeException implements ResourceExhausted
{
    use CarriesErrorCode {
        CarriesErrorCode::__construct as private carry;
    }

    /** Whole seconds until the limit admits the call again, at least 1; null when unknown. */
    public private(set) ?int $retryAfterSeconds;

    public function __construct(ErrorCode $errorCode, string $message, ?int $retryAfterSeconds = null, ?Throwable $previous = null)
    {
        $this->retryAfterSeconds = $retryAfterSeconds === null ? null : max(1, $retryAfterSeconds);
        $this->carry(errorCode: $errorCode, message: $message, previous: $previous);
    }
}
