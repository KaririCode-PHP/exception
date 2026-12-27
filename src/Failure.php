<?php

declare(strict_types=1);

namespace KaririCode\Exception;

use KaririCode\Contract\Exception\ClientSafe;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Resilience\CallNotPermittedException;
use KaririCode\Contract\Resilience\RateLimitDecision;
use KaririCode\Contract\Result\ValidationError;
use KaririCode\Contract\Result\ValidationResult;
use Throwable;

/**
 * A failure as every protocol edge reads it: its category, the text the
 * caller may read, the component's code, the fields that failed, and how
 * long to wait before trying again. An edge builds one per failure and
 * encodes it in its own protocol (Specification ADR-001): a problem details
 * body, a gRPC status, a GraphQL error entry, an exit code.
 *
 * Preconditions: of() takes any Throwable; invalid() takes a result that
 * is not valid and rateLimited() a decision that denied the call, and each
 * throws ValidResultIsNoFailureException or AllowedDecisionIsNoFailureException
 * (EX_1505, EX_1506) otherwise. The text
 * follows decision 3 of Specification ADR-001: a ClientSafe text where the
 * category allows it; the exception's own message, without its
 * `[PREFIX_code]` tag, for Validation, Protocol and NotFound; a generic text
 * otherwise, so a fault of the server never shows its message (CWE-209).
 * The code is kept for the faults a caller can act on and dropped for the
 * others; the cause stays for logs and is never meant for the caller.
 *
 * Thread-safety: immutable; share it freely within the call that failed.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Exception\Category;
 * use KaririCode\Exception\Failure;
 *
 * $failure = Failure::of(InvoiceNotFoundException::forNumber());
 *
 * assert($failure->category === Category::NotFound);
 * assert($failure->message === 'No invoice has that number.');
 * assert($failure->code === 'IV_7210');
 *
 * $hidden = Failure::of(LedgerUnavailableException::unreachable(new \RuntimeException('Connection refused.')));
 *
 * assert($hidden->category === Category::Runtime);
 * assert($hidden->message === 'The service is temporarily unavailable; try again later.');
 * assert($hidden->code === null);
 * ```
 *
 * References: KaririCode Specification ADR-001, decisions 2 to 4; Spec
 * 4.6.1 §8.1, §8.4 and §23.6; Google AIP-193 (ErrorInfo, BadRequest,
 * RetryInfo); MITRE CWE-209; ADR-005 of this package.
 *
 * @api
 * @see https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md
 */
final readonly class Failure
{
    /** The tag CarriesErrorCode writes, and the registry asks of every component: `[IV_7210] `. */
    private const string CODE_TAG = '/\A\[([A-Z][A-Z0-9]{1,3}_\d{4})\] /';

    /**
     * @param Category $category what the failure means
     * @param string $message the text the caller may read
     * @param ?string $code the component's code, `IV_7210`, for a fault the caller can act on
     * @param list<ValidationError> $violations every field that failed, in the order the rules ran
     * @param ?int $retryAfterSeconds whole seconds to wait before trying again; null when unknown
     * @param ?Throwable $cause the exception, for logs; null when the failure came from a result
     */
    private function __construct(
        public Category $category,
        public string $message,
        public ?string $code,
        public array $violations,
        public ?int $retryAfterSeconds,
        public ?Throwable $cause,
    ) {}

    /** The failure an exception stands for, classified by its family. */
    public static function of(Throwable $error): self
    {
        $category = Category::of($error);

        return new self(
            category: $category,
            message: self::textFor($error, $category),
            code: $category->isClientFault() ? self::codeOf($error->getMessage()) : null,
            violations: [],
            retryAfterSeconds: self::delayOf($error),
            cause: $error,
        );
    }

    /** A Validation failure that lists every error of the result. */
    public static function invalid(ValidationResult $result): self
    {
        if ($result->isValid) {
            throw ValidResultIsNoFailureException::fromValidResult();
        }

        return new self(category: Category::Validation, message: self::genericText(Category::Validation), code: null, violations: $result->errors, retryAfterSeconds: null, cause: null);
    }

    /** A ResourceExhausted failure that waits as long as the decision says. */
    public static function rateLimited(RateLimitDecision $decision): self
    {
        if ($decision->allowed) {
            throw AllowedDecisionIsNoFailureException::fromAllowedDecision();
        }

        return new self(category: Category::ResourceExhausted, message: self::genericText(Category::ResourceExhausted), code: null, violations: [], retryAfterSeconds: max(1, $decision->retryAfter), cause: null);
    }

    private static function textFor(Throwable $error, Category $category): string
    {
        if ($error instanceof ClientSafe && self::showsClientText($category)) {
            return $error->clientMessage();
        }

        return match ($category) {
            Category::Validation, Category::Protocol, Category::NotFound => self::ownText($error->getMessage(), $category),
            default => self::genericText($category),
        };
    }

    /** Decision 3 of Specification ADR-001: never for Runtime itself or the faults of the server. */
    private static function showsClientText(Category $category): bool
    {
        return match ($category) {
            Category::Runtime, Category::Configuration, Category::ContainerFailure, Category::Internal => false,
            default => true,
        };
    }

    private static function ownText(string $message, Category $category): string
    {
        $text = preg_replace(self::CODE_TAG, '', $message) ?? $message;

        return $text === '' ? self::genericText($category) : $text;
    }

    private static function codeOf(string $message): ?string
    {
        return preg_match(self::CODE_TAG, $message, $match) === 1 ? $match[1] : null;
    }

    private static function delayOf(Throwable $error): ?int
    {
        return match (true) {
            $error instanceof ResourceExhausted => $error->retryAfterSeconds,
            $error instanceof CallNotPermittedException => $error->retryAfterSeconds,
            default => null,
        };
    }

    private static function genericText(Category $category): string
    {
        return match ($category) {
            Category::Validation => 'The request content is invalid.',
            Category::Protocol => 'The request is malformed.',
            Category::NotFound => 'The requested resource does not exist.',
            Category::Unauthenticated => 'The request is not authenticated.',
            Category::PermissionDenied => 'The caller may not perform this operation.',
            Category::Conflict => 'The resource changed after it was read; read it again and retry.',
            Category::ResourceExhausted => 'Too many requests; try again later.',
            Category::DeadlineExceeded => 'The operation did not finish in time.',
            Category::Runtime => 'The service is temporarily unavailable; try again later.',
            Category::Configuration, Category::ContainerFailure, Category::Internal => 'The server could not complete the request.',
        };
    }
}
