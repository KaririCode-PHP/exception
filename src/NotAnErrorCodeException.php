<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * A code table was given a name that does not identify an ErrorCode enum.
 *
 * Preconditions: none. The rejected name is not repeated in the message.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Exception\ErrorCodeTable;
 * use KaririCode\Exception\NotAnErrorCodeException;
 *
 * $caught = null;
 * try {
 *     new ErrorCodeTable(\ArrayObject::class);
 * } catch (NotAnErrorCodeException $e) {
 *     $caught = $e;
 * }
 * assert($caught?->getCode() === 1501);
 * ```
 *
 * References: KaririCode Specification §8.4; ADR-006.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-006-the-shape-of-a-failure-class.md
 */
final class NotAnErrorCodeException extends ConfigurationException
{
    private function __construct()
    {
        parent::__construct(
            ExceptionCode::NotAnErrorCode,
            'ErrorCodeTable takes the class name of an enum that implements KaririCode\Exception\ErrorCode.',
        );
    }

    public static function notAnErrorCode(): self
    {
        return new self();
    }
}
