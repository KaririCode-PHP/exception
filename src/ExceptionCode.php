<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * Codes of kariricode/exception itself: block 1500–1599, prefix EX, in the
 * registry. EX_1500–EX_1504 flag mistakes in a component's code table, so
 * they surface in that component's conformance test long before
 * production; EX_1505 and EX_1506 flag an edge that builds a Failure from
 * an outcome that is not one.
 *
 * Preconditions: values are stable API; a retired case keeps its number
 * out of circulation.
 *
 * Thread-safety: enum cases are immutable singletons.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Exception\ExceptionCode;
 *
 * assert(ExceptionCode::CodeOutsideBlock->value === 1504);
 * assert(ExceptionCode::prefix() === 'EX');
 * assert(ExceptionCode::block()->contains(1599));
 * ```
 *
 * References: ADR-002; docs/CODE-BLOCKS.md.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/CODE-BLOCKS.md
 */
enum ExceptionCode: int implements ErrorCode
{
    case InvalidCodeBlock = 1500;
    case NotAnErrorCode = 1501;
    case InvalidPrefix = 1502;
    case NotIntBacked = 1503;
    case CodeOutsideBlock = 1504;
    case ValidResultIsNoFailure = 1505;
    case AllowedDecisionIsNoFailure = 1506;

    #[\Override]
    public static function prefix(): string
    {
        return 'EX';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(1500, 1599);
    }
}
