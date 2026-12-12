<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

use KaririCode\Contract\Exception\ClientSafe;
use KaririCode\Exception\UnauthenticatedException;

/** Fixture: an Unauthenticated failure that carries a text for the caller. Example: `throw TokenRejectedException::signedWithRetiredKey();` */
final class TokenRejectedException extends UnauthenticatedException implements ClientSafe
{
    public static function signedWithRetiredKey(): self
    {
        return new self(InvoiceCode::SessionExpired, 'The token was signed with key k1, which is retired.');
    }

    #[\Override]
    public function clientMessage(): string
    {
        return 'The access token was rejected.';
    }
}
