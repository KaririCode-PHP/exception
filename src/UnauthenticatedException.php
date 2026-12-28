<?php

declare(strict_types=1);

namespace KaririCode\Exception;

use KaririCode\Contract\Exception\Unauthenticated;
use Throwable;

/**
 * Base of a component's Unauthenticated failures: the caller did not prove
 * who it is, because a credential is missing, malformed, expired, revoked
 * or not trusted. It extends SPL's \RuntimeException, the parent
 * kariricode/contract suggests.
 *
 * Preconditions: a subclass passes a case of its component's ErrorCode and
 * a message for the logs, which never holds the credential (E-047). The
 * caller reads a generic text unless the subclass also implements
 * ClientSafe (Specification ADR-001, decision 3).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Exception\Unauthenticated;
 * use KaririCode\Exception\UnauthenticatedException;
 *
 * final class SessionExpiredException extends UnauthenticatedException
 * {
 *     private function __construct()
 *     {
 *         parent::__construct(InvoiceCode::SessionExpired, 'The session expired after the idle timeout.');
 *     }
 *
 *     public static function afterIdleTimeout(): self
 *     {
 *         return new self();
 *     }
 * }
 *
 * assert((new \ReflectionClass(SessionExpiredException::class))->getConstructor()->isPrivate());
 *
 * $e = SessionExpiredException::afterIdleTimeout();
 *
 * assert($e instanceof Unauthenticated && $e instanceof \RuntimeException);
 * assert($e->getMessage() === '[IV_7260] The session expired after the idle timeout.');
 * ```
 *
 * Every edge answers it as Specification ADR-001 sets: HTTP 401 with a
 * WWW-Authenticate challenge, gRPC UNAUTHENTICATED.
 *
 * References: kariricode/contract Exception\Unauthenticated and its
 * ADR-011; KaririCode Specification ADR-001; ADR-001 and ADR-005 of this
 * package; RFC 9110 §15.5.2.
 *
 * @api
 * @see https://www.rfc-editor.org/rfc/rfc9110#section-15.5.2
 */
abstract class UnauthenticatedException extends \RuntimeException implements Unauthenticated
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
