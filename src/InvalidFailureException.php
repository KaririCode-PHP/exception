<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * An edge asked for a Failure from an outcome that is not one: a validation
 * result without errors, or a rate-limit decision that allows the call.
 * Failure throws it, so the defect surfaces in the edge's own tests.
 *
 * Preconditions: none. The message states the rule and repeats nothing of
 * the outcome (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Result\ValidationResult;
 * use KaririCode\Exception\Failure;
 * use KaririCode\Exception\InvalidFailureException;
 *
 * $valid = new class () implements ValidationResult {
 *     public bool $isValid { get => true; }
 *     public array $errors { get => []; }
 * };
 *
 * $caught = null;
 *
 * try {
 *     Failure::invalid($valid);
 * } catch (InvalidFailureException $e) {
 *     $caught = $e;
 * }
 *
 * assert($caught?->getCode() === 1505);
 * ```
 *
 * References: ADR-005 of this package; KaririCode Specification ADR-001;
 * KaririCode Spec V4.3.3 §8.4.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-005-failure-classification.md
 */
final class InvalidFailureException extends ConfigurationException
{
    /**
     * @deprecated 2.2.0 Private in 3.0.0: build it through its named constructors (Specification 4.8.0 §8.4; ADR-006).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function fromValidResult(): self
    {
        return new self(
            ExceptionCode::ValidResultIsNoFailure,
            'A validation failure is built from a result that is not valid; this one has no error.',
        );
    }

    public static function fromAllowedDecision(): self
    {
        return new self(
            ExceptionCode::AllowedDecisionIsNoFailure,
            'A rate-limit failure is built from a decision that denies the call; this one allows it.',
        );
    }
}
