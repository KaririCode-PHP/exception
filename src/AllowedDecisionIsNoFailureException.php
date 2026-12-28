<?php

declare(strict_types=1);

namespace KaririCode\Exception;

/**
 * An edge tried to project an allowed rate-limit decision as a Failure.
 *
 * Preconditions: none. The message does not repeat the decision.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Resilience\RateLimitDecision;
 * use KaririCode\Exception\AllowedDecisionIsNoFailureException;
 * use KaririCode\Exception\Failure;
 *
 * $allowed = new class () implements RateLimitDecision {
 *     public bool $allowed { get => true; }
 *     public int $limit { get => 10; }
 *     public int $remaining { get => 9; }
 *     public int $retryAfter { get => 0; }
 *     public int $resetAfter { get => 1; }
 * };
 * $caught = null;
 * try {
 *     Failure::rateLimited($allowed);
 * } catch (AllowedDecisionIsNoFailureException $e) {
 *     $caught = $e;
 * }
 * assert($caught?->getCode() === 1506);
 * ```
 *
 * References: KaririCode Specification §8.4; ADR-006.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-006-the-shape-of-a-failure-class.md
 */
final class AllowedDecisionIsNoFailureException extends ConfigurationException
{
    private function __construct()
    {
        parent::__construct(
            ExceptionCode::AllowedDecisionIsNoFailure,
            'A rate-limit failure is built from a decision that denies the call; this one allows it.',
        );
    }

    public static function fromAllowedDecision(): self
    {
        return new self();
    }
}
