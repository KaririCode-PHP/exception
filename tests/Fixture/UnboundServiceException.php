<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

use KaririCode\Exception\NotFoundException;
use Psr\Container\NotFoundExceptionInterface;

/**
 * Fixture: what a PSR-11 container throws for an identifier it never bound;
 * it is NotFound for the contract and a ContainerExceptionInterface for
 * PSR-11. Example: `throw UnboundServiceException::forId();`
 */
final class UnboundServiceException extends NotFoundException implements NotFoundExceptionInterface
{
    public static function forId(): self
    {
        return new self(InvoiceCode::GatewayUnbuildable, 'No service is bound to the identifier the caller asked for.');
    }
}
