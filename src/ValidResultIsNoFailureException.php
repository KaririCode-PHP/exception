<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * An edge tried to project a valid validation result as a Failure.
 *
 * Preconditions: none. The message does not repeat the validation result.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Result\ValidationResult;
 * use KaririCode\Exception\Failure;
 * use KaririCode\Exception\ValidResultIsNoFailureException;
 *
 * $valid = new class () implements ValidationResult {
 *     public bool $isValid { get => true; }
 *     public array $errors { get => []; }
 * };
 * $caught = null;
 * try {
 *     Failure::invalid($valid);
 * } catch (ValidResultIsNoFailureException $e) {
 *     $caught = $e;
 * }
 * assert($caught?->getCode() === 1505);
 * ```
 *
 * References: KaririCode Specification §8.4; ADR-006.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-006-the-shape-of-a-failure-class.md
 */
final class ValidResultIsNoFailureException extends ConfigurationException
{
    private function __construct()
    {
        parent::__construct(
            ExceptionCode::ValidResultIsNoFailure,
            'A validation failure is built from a result that is not valid; this one has no error.',
        );
    }

    public static function fromValidResult(): self
    {
        return new self();
    }
}
