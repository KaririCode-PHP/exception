<?php

declare(strict_types=1);

namespace KaririCode\Exception;

use KaririCode\Contract\Exception\PermissionDenied;
use Throwable;

/**
 * Base of a component's PermissionDenied failures: the caller is known but
 * may not run this operation on this resource. It extends SPL's
 * \RuntimeException, the parent kariricode/contract suggests.
 *
 * Preconditions: a subclass passes a case of its component's ErrorCode and
 * a message for the logs. Authorization decisions return a result
 * (Spec 4.6.1 §8.1); throw this only where a denial must leave the call,
 * and never resolve a failed evaluation to anything else (§8.3).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Exception\PermissionDenied;
 * use KaririCode\Exception\PermissionDeniedException;
 *
 * final class TenantSuspendedException extends PermissionDeniedException
 * {
 *     private function __construct()
 *     {
 *         parent::__construct(InvoiceCode::TenantSuspended, 'The tenant is suspended and may not issue invoices.');
 *     }
 *
 *     public static function forBilling(): self
 *     {
 *         return new self();
 *     }
 * }
 *
 * assert((new \ReflectionClass(TenantSuspendedException::class))->getConstructor()->isPrivate());
 *
 * $e = TenantSuspendedException::forBilling();
 *
 * assert($e instanceof PermissionDenied && $e instanceof \RuntimeException);
 * assert($e->getCode() === 7265);
 * ```
 *
 * Every edge answers it as Specification ADR-001 sets: HTTP 403, gRPC
 * PERMISSION_DENIED.
 *
 * References: kariricode/contract Exception\PermissionDenied and its
 * ADR-011; KaririCode Specification ADR-001; Spec 4.6.1 §8.1 and §8.3;
 * RFC 9110 §15.5.4.
 *
 * @api
 * @see https://www.rfc-editor.org/rfc/rfc9110#section-15.5.4
 */
abstract class PermissionDeniedException extends \RuntimeException implements PermissionDenied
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
