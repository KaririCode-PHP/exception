<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * A component's ErrorCode enum, checked against the registry rules:
 * int-backed, a prefix of the registry's shape, and every case inside the
 * declared block. Build one in the component's conformance test; the
 * construction is the check, so a table that exists is valid.
 *
 * Preconditions: the constructor throws one of the specific registry exceptions
 * (EX_1500–EX_1504) at the first
 * rule broken. Duplicate values need no check: PHP refuses an enum with two
 * cases of the same value. Overlaps with other components are checked
 * against CODE-BLOCKS.md, not here.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none beyond calling the enum's prefix(), block() and
 * cases().
 *
 * Example:
 *
 * ```php
 * use KaririCode\Exception\CodeBlock;
 * use KaririCode\Exception\ErrorCodeTable;
 *
 * $table = new ErrorCodeTable(InvoiceCode::class);
 *
 * assert($table->prefix === 'IV');
 * assert($table->block->overlaps(new CodeBlock(7200, 7299)));
 * ```
 *
 * In a PHPUnit conformance test the same construction runs inside a test method.
 *
 * References: KaririCode Spec V4.3.3 §8.4 and §19.1 (conformance layer);
 * ADR-001; ADR-002.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-002-code-block-registry.md
 */
final readonly class ErrorCodeTable
{
    /** @var class-string<ErrorCode> */
    public string $enum;

    public string $prefix;

    public CodeBlock $block;

    /**
     * @throws NotAnErrorCodeException when the name is not an ErrorCode enum
     * @throws InvalidErrorCodePrefixException when the prefix is invalid
     * @throws InvalidCodeBlockException when block() is invalid
     * @throws ErrorCodeNotIntBackedException when the enum is not int-backed
     * @throws ErrorCodeOutsideBlockException when a case lies outside its block
     */
    public function __construct(string $enum)
    {
        // Only an enum can implement ErrorCode, which extends BackedEnum.
        if (!is_subclass_of($enum, ErrorCode::class)) {
            throw NotAnErrorCodeException::notAnErrorCode();
        }

        $prefix = $enum::prefix();

        if (preg_match('/\A[A-Z][A-Z0-9]{1,3}\z/', $prefix) !== 1) {
            throw InvalidErrorCodePrefixException::invalidPrefix($enum);
        }

        $block = $enum::block();

        foreach ($enum::cases() as $case) {
            if (!is_int($case->value)) {
                throw ErrorCodeNotIntBackedException::notIntBacked($enum);
            }

            if (!$block->contains($case->value)) {
                throw ErrorCodeOutsideBlockException::codeOutsideBlock($enum, $case->name);
            }
        }

        $this->enum = $enum;
        $this->prefix = $prefix;
        $this->block = $block;
    }
}
