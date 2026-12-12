<?php

declare(strict_types=1);

namespace KaririCode\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Conflict;
use KaririCode\Contract\Exception\ContainerFailure;
use KaririCode\Contract\Exception\DeadlineExceeded;
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\PermissionDenied;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Unauthenticated;
use KaririCode\Contract\Exception\Validation;
use Throwable;

/**
 * What a failure means, whatever protocol carried the request: one case
 * per family of kariricode/contract, and Internal for a Throwable that has
 * none. Each protocol encodes the case in its own way (Specification
 * ADR-001); the value is the name a log line or a GraphQL `extensions.code`
 * can carry.
 *
 * Preconditions: of() reads types only, never the message. A Throwable that
 * implements two families takes the one listed first in of(), which puts
 * the faults of the server before those of the caller, so a mistake fails
 * closed. An exception of PSR-11 (`Psr\Container\ContainerExceptionInterface`,
 * found by name, without depending on psr/container) is ContainerFailure,
 * even when it also implements NotFound: at an edge, a lookup the container
 * could not satisfy is a defect of the server, not a resource the caller
 * named (Spec 4.6.1 §8.4).
 *
 * Thread-safety: enum cases are immutable singletons; of() keeps no state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Exception\Category;
 *
 * assert(Category::of(InvoiceNotFoundException::forNumber()) === Category::NotFound);
 * assert(Category::of(new \LogicException('not an ecosystem failure')) === Category::Internal);
 * assert(Category::NotFound->isClientFault() && !Category::Runtime->isClientFault());
 * assert(Category::ResourceExhausted->value === 'RESOURCE_EXHAUSTED');
 * ```
 *
 * References: KaririCode Specification ADR-001 (protocol-agnostic error
 * model); kariricode/contract ADR-005 and ADR-011; Spec 4.6.1 §8.4; ADR-005
 * of this package; Google AIP-193; gRPC status codes.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md
 */
enum Category: string
{
    case Validation = 'VALIDATION';
    case Protocol = 'PROTOCOL';
    case NotFound = 'NOT_FOUND';
    case Unauthenticated = 'UNAUTHENTICATED';
    case PermissionDenied = 'PERMISSION_DENIED';
    case Conflict = 'CONFLICT';
    case ResourceExhausted = 'RESOURCE_EXHAUSTED';
    case DeadlineExceeded = 'DEADLINE_EXCEEDED';
    case Runtime = 'RUNTIME';
    case Configuration = 'CONFIGURATION';
    case ContainerFailure = 'CONTAINER_FAILURE';
    case Internal = 'INTERNAL';

    private const string PSR_CONTAINER_EXCEPTION = 'Psr\Container\ContainerExceptionInterface';

    /** The category of a Throwable, from its family alone. */
    public static function of(Throwable $error): self
    {
        return match (true) {
            $error instanceof ContainerFailure, self::isPsrContainerException($error) => self::ContainerFailure,
            $error instanceof Configuration => self::Configuration,
            $error instanceof Conflict => self::Conflict,
            $error instanceof ResourceExhausted => self::ResourceExhausted,
            $error instanceof DeadlineExceeded => self::DeadlineExceeded,
            $error instanceof Runtime => self::Runtime,
            $error instanceof Unauthenticated => self::Unauthenticated,
            $error instanceof PermissionDenied => self::PermissionDenied,
            $error instanceof NotFound => self::NotFound,
            $error instanceof Protocol => self::Protocol,
            $error instanceof Validation => self::Validation,
            default => self::Internal,
        };
    }

    /** PSR-11 found by name: the package does not depend on psr/container. */
    private static function isPsrContainerException(Throwable $error): bool
    {
        $interfaces = class_implements($error);

        return is_array($interfaces) && array_key_exists(self::PSR_CONTAINER_EXCEPTION, $interfaces);
    }

    /**
     * Whether the caller can act on it: correct the input, authenticate,
     * ask for access, read again, or wait for its quota. The other cases are
     * faults of the server or of a dependency.
     */
    public function isClientFault(): bool
    {
        return match ($this) {
            self::Validation, self::Protocol, self::NotFound, self::Unauthenticated,
            self::PermissionDenied, self::Conflict, self::ResourceExhausted => true,
            self::DeadlineExceeded, self::Runtime, self::Configuration, self::ContainerFailure, self::Internal => false,
        };
    }
}
