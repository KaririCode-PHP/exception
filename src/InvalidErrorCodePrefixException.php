<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * An ErrorCode enum declared a prefix that does not have the registry shape.
 *
 * Preconditions: the enum is a PHP-validated class name. The rejected prefix
 * is not repeated in the message.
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
 * use KaririCode\Exception\InvalidErrorCodePrefixException;
 *
 * enum LowercasePrefixExample: int implements ErrorCode
 * {
 *     case Invalid = 7200;
 *
 *     public static function prefix(): string
 *     {
 *         return 'iv';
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
 *     new ErrorCodeTable(LowercasePrefixExample::class);
 * } catch (InvalidErrorCodePrefixException $e) {
 *     $caught = $e;
 * }
 * assert($caught?->getCode() === 1502);
 * ```
 *
 * References: KaririCode Specification §8.4; ADR-006.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-006-the-shape-of-a-failure-class.md
 */
final class InvalidErrorCodePrefixException extends ConfigurationException
{
    /** @param class-string<ErrorCode> $enum */
    private function __construct(string $enum)
    {
        parent::__construct(
            ExceptionCode::InvalidPrefix,
            sprintf('The prefix of %s must be a capital letter followed by 1 to 3 capital letters or digits.', $enum),
        );
    }

    /** @param class-string<ErrorCode> $enum */
    public static function invalidPrefix(string $enum): self
    {
        return new self($enum);
    }
}
