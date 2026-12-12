<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

use KaririCode\Exception\UnauthenticatedException;

/** Fixture: an Unauthenticated failure without a text for the caller. Example: `throw SessionExpiredException::afterIdleTimeout();` */
final class SessionExpiredException extends UnauthenticatedException
{
    public static function afterIdleTimeout(): self
    {
        return new self(InvoiceCode::SessionExpired, 'The session expired after the idle timeout.');
    }
}
