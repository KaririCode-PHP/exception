<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * An ErrorCode enum was backed by strings instead of integers.
 *
 * Preconditions: the enum is a PHP-validated class name. The rejected case
 * value is not repeated in the message.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Exception\CodeBlock;
 * use KaririCode\Exception\ErrorCode;
 * use KaririCode\Exception\ErrorCodeTable;
 * use KaririCode\Exception\ErrorCodeNotIntBackedException;
 *
 * enum StringBackedExample: string implements ErrorCode
 * {
 *     case Invalid = 'invalid';
 *
 *     public static function prefix(): string
 *     {
 *         return 'IV';
 *     }
 *
 *     public static function block(): CodeBlock
 *     {
 *         return new CodeBlock(7200, 7299);
 *     }
 * }
 *
 * $caught = null;
 * try {
 *     new ErrorCodeTable(StringBackedExample::class);
 * } catch (ErrorCodeNotIntBackedException $e) {
 *     $caught = $e;
 * }
 * assert($caught?->getCode() === 1503);
 * ```
 *
 * References: KaririCode Specification §8.4; ADR-006.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-006-the-shape-of-a-failure-class.md
 */
final class ErrorCodeNotIntBackedException extends ConfigurationException
{
    /** @param class-string<ErrorCode> $enum */
    private function __construct(string $enum)
    {
        parent::__construct(
            ExceptionCode::NotIntBacked,
            sprintf('%s must be backed by int, because getCode() returns the case value.', $enum),
        );
    }

    /** @param class-string<ErrorCode> $enum */
    public static function notIntBacked(string $enum): self
    {
        return new self($enum);
    }
}
