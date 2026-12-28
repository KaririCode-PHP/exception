<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * An ErrorCode case lies outside the block declared by its own enum.
 *
 * Preconditions: the enum and case are PHP-validated identifiers. The
 * rejected numeric value is not repeated in the message.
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
 * use KaririCode\Exception\ErrorCodeOutsideBlockException;
 *
 * enum StrayCodeExample: int implements ErrorCode
 * {
 *     case Late = 7300;
 *
 *     public static function prefix(): string
 *     {
 *         return 'ST';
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
 *     new ErrorCodeTable(StrayCodeExample::class);
 * } catch (ErrorCodeOutsideBlockException $e) {
 *     $caught = $e;
 * }
 * assert($caught?->getCode() === 1504);
 * ```
 *
 * References: KaririCode Specification §8.4; ADR-006.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-006-the-shape-of-a-failure-class.md
 */
final class ErrorCodeOutsideBlockException extends ConfigurationException
{
    /** @param class-string<ErrorCode> $enum */
    private function __construct(string $enum, string $case)
    {
        parent::__construct(
            ExceptionCode::CodeOutsideBlock,
            sprintf('Case %s::%s lies outside the block that %s declares.', $enum, $case, $enum),
        );
    }

    /** @param class-string<ErrorCode> $enum */
    public static function codeOutsideBlock(string $enum, string $case): self
    {
        return new self($enum, $case);
    }
}
