<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Unit;

use Closure;
use KaririCode\Contract\Exception\ClientSafe;
use KaririCode\Contract\Exception\Conflict;
use KaririCode\Contract\Exception\DeadlineExceeded;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Contract\Resilience\CallNotPermittedException;
use KaririCode\Contract\Resilience\RateLimitDecision;
use KaririCode\Contract\Result\ValidationError;
use KaririCode\Contract\Result\ValidationResult;
use KaririCode\Exception\AllowedDecisionIsNoFailureException;
use KaririCode\Exception\CarriesErrorCode;
use KaririCode\Exception\Category;
use KaririCode\Exception\ConfigurationException;
use KaririCode\Exception\ConflictException;
use KaririCode\Exception\ContainerException;
use KaririCode\Exception\DeadlineExceededException;
use KaririCode\Exception\ExceptionCode;
use KaririCode\Exception\Failure;
use KaririCode\Exception\NotFoundException;
use KaririCode\Exception\PermissionDeniedException;
use KaririCode\Exception\ProtocolException;
use KaririCode\Exception\ResourceExhaustedException;
use KaririCode\Exception\RuntimeException;
use KaririCode\Exception\Tests\Fixture\GatewayUnbuildableException;
use KaririCode\Exception\Tests\Fixture\InvoiceChangedException;
use KaririCode\Exception\Tests\Fixture\InvoiceCode;
use KaririCode\Exception\Tests\Fixture\InvoiceNotFoundException;
use KaririCode\Exception\Tests\Fixture\LedgerTimedOutException;
use KaririCode\Exception\Tests\Fixture\LedgerUnavailableException;
use KaririCode\Exception\Tests\Fixture\MalformedPayloadException;
use KaririCode\Exception\Tests\Fixture\NegativeAmountException;
use KaririCode\Exception\Tests\Fixture\QuotaUsedUpException;
use KaririCode\Exception\Tests\Fixture\SessionExpiredException;
use KaririCode\Exception\Tests\Fixture\TaxRateException;
use KaririCode\Exception\Tests\Fixture\TenantSuspendedException;
use KaririCode\Exception\Tests\Fixture\TokenRejectedException;
use KaririCode\Exception\UnauthenticatedException;
use KaririCode\Exception\ValidationException;
use KaririCode\Exception\ValidResultIsNoFailureException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use Throwable;

#[CoversClass(Failure::class)]
#[CoversClass(AllowedDecisionIsNoFailureException::class)]
#[CoversClass(ValidResultIsNoFailureException::class)]
#[UsesClass(Category::class)]
#[UsesClass(ExceptionCode::class)]
#[UsesClass(ValidationException::class)]
#[UsesClass(ProtocolException::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(UnauthenticatedException::class)]
#[UsesClass(PermissionDeniedException::class)]
#[UsesClass(ConflictException::class)]
#[UsesClass(ResourceExhaustedException::class)]
#[UsesClass(DeadlineExceededException::class)]
#[UsesClass(RuntimeException::class)]
#[UsesClass(ConfigurationException::class)]
#[UsesClass(ContainerException::class)]
#[UsesTrait(CarriesErrorCode::class)]
final class FailureTest extends TestCase
{
    #[Test]
    public function aFailureTheCallerCanActOnShowsItsOwnTextAndItsCode(): void
    {
        $error = InvoiceNotFoundException::forNumber();
        $failure = Failure::of($error);

        self::assertSame(Category::NotFound, $failure->category);
        self::assertSame('No invoice has that number.', $failure->message);
        self::assertSame('IV_7210', $failure->code);
        self::assertSame([], $failure->violations);
        self::assertNull($failure->retryAfterSeconds);
        self::assertSame($error, $failure->cause);
    }

    /**
     * @return iterable<string, array{Closure(): Throwable, string, string}>
     */
    public static function ownTexts(): iterable
    {
        yield 'validation' => [static fn(): Throwable => NegativeAmountException::belowZero(), 'An invoice amount cannot be negative.', 'IV_7200'];
        yield 'protocol' => [static fn(): Throwable => MalformedPayloadException::notJson(new \JsonException('Syntax error')), 'The invoice payload is not valid JSON.', 'IV_7230'];
    }

    /**
     * @param Closure(): Throwable $build
     */
    #[Test]
    #[DataProvider('ownTexts')]
    public function validationAndProtocolShowTheirOwnTextWithoutTheTag(Closure $build, string $text, string $code): void
    {
        $failure = Failure::of($build());

        self::assertSame($text, $failure->message);
        self::assertSame($code, $failure->code);
    }

    #[Test]
    public function aMessageWithoutATagKeepsItsTextAndHasNoCode(): void
    {
        $failure = Failure::of(new class ('Rejected [IV_7200] in the middle.') extends \DomainException implements Validation {});

        self::assertSame('Rejected [IV_7200] in the middle.', $failure->message);
        self::assertNull($failure->code);
    }

    /**
     * @return iterable<string, array{Closure(): Throwable, string}>
     */
    public static function genericTexts(): iterable
    {
        yield 'validation, empty text' => [static fn(): Throwable => NegativeAmountException::withText(''), 'The request content is invalid.'];
        yield 'protocol, empty text' => [static fn(): Throwable => new class (InvoiceCode::MalformedPayload, '') extends ProtocolException {}, 'The request is malformed.'];
        yield 'not found, empty text' => [static fn(): Throwable => new class (InvoiceCode::InvoiceMissing, '') extends NotFoundException {}, 'The requested resource does not exist.'];
        yield 'unauthenticated' => [static fn(): Throwable => SessionExpiredException::afterIdleTimeout(), 'The request is not authenticated.'];
        yield 'permission denied' => [static fn(): Throwable => TenantSuspendedException::forBilling(), 'The caller may not perform this operation.'];
        yield 'conflict' => [static fn(): Throwable => InvoiceChangedException::sinceRead(), 'The resource changed after it was read; read it again and retry.'];
        yield 'resource exhausted' => [static fn(): Throwable => QuotaUsedUpException::forTheMinute(12), 'Too many requests; try again later.'];
        yield 'deadline exceeded' => [static fn(): Throwable => LedgerTimedOutException::afterLimit(), 'The operation did not finish in time.'];
        yield 'runtime' => [static fn(): Throwable => LedgerUnavailableException::unreachable(new \RuntimeException('Connection refused.')), 'The service is temporarily unavailable; try again later.'];
        yield 'configuration' => [static fn(): Throwable => TaxRateException::unset(), 'The server could not complete the request.'];
        yield 'container failure' => [static fn(): Throwable => GatewayUnbuildableException::factoryFailed(new \LogicException('cycle')), 'The server could not complete the request.'];
        yield 'no family' => [static fn(): Throwable => new \LogicException('[IV_7250] SELECT * FROM ledger'), 'The server could not complete the request.'];
    }

    /**
     * @param Closure(): Throwable $build
     */
    #[Test]
    #[DataProvider('genericTexts')]
    public function aFailureWithoutTextOfItsOwnShowsTheGenericOneOfItsCategory(Closure $build, string $text): void
    {
        self::assertSame($text, Failure::of($build())->message);
    }

    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function serverFaults(): iterable
    {
        yield 'deadline exceeded' => [static fn(): Throwable => LedgerTimedOutException::afterLimit()];
        yield 'runtime' => [static fn(): Throwable => LedgerUnavailableException::unreachable(new \RuntimeException('Connection refused.'))];
        yield 'configuration' => [static fn(): Throwable => TaxRateException::unset()];
        yield 'container failure' => [static fn(): Throwable => GatewayUnbuildableException::factoryFailed(new \LogicException('cycle'))];
        yield 'no family' => [static fn(): Throwable => new \LogicException('[IV_7250] SELECT * FROM ledger')];
    }

    /**
     * @param Closure(): Throwable $build
     */
    #[Test]
    #[DataProvider('serverFaults')]
    #[Group('fail-closed')]
    public function aFaultOfTheServerDropsItsCodeButKeepsItsCause(Closure $build): void
    {
        $error = $build();
        $failure = Failure::of($error);

        self::assertNull($failure->code);
        self::assertSame($error, $failure->cause);
        self::assertStringNotContainsString('[IV_', $failure->message);
    }

    /** @return iterable<string, array{Closure(): Throwable}> */
    public static function contradictoryRuntimeSubfamilies(): iterable
    {
        yield 'conflict and deadline exceeded' => [static fn(): Throwable => new class ('[IV_7200] Internal failure.') extends \RuntimeException implements Conflict, DeadlineExceeded {}];
        yield 'resource exhausted and deadline exceeded' => [static fn(): Throwable => new class ('[IV_7200] Internal failure.') extends \RuntimeException implements ResourceExhausted, DeadlineExceeded {
            public ?int $retryAfterSeconds {
                get => 7;
            }
        }];
    }

    /** @param Closure(): Throwable $build */
    #[Test]
    #[DataProvider('contradictoryRuntimeSubfamilies')]
    #[Group('fail-closed')]
    public function aContradictoryRuntimeSubfamilyKeepsTheServerClassification(Closure $build): void
    {
        $error = $build();
        $failure = Failure::of($error);

        self::assertSame(Category::DeadlineExceeded, $failure->category);
        self::assertFalse($failure->category->isClientFault());
        self::assertSame('The operation did not finish in time.', $failure->message);
        self::assertNull($failure->code);
        self::assertSame($error, $failure->cause);
    }

    #[Test]
    public function aClientSafeTextReplacesTheGenericOne(): void
    {
        $failure = Failure::of(TokenRejectedException::signedWithRetiredKey());

        self::assertSame(Category::Unauthenticated, $failure->category);
        self::assertSame('The access token was rejected.', $failure->message);
        self::assertSame('IV_7260', $failure->code);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aClientSafeTextIsShownForADeadlineButNotForRuntimeItself(): void
    {
        $late = new class (InvoiceCode::LedgerTimedOut, 'Ledger at 10.0.0.7 took 5 s.') extends DeadlineExceededException implements ClientSafe {
            #[\Override]
            public function clientMessage(): string
            {
                return 'The ledger is slow; the invoice may still be issued.';
            }
        };
        $down = new class (InvoiceCode::LedgerUnreachable, 'Ledger at 10.0.0.7 refused.') extends RuntimeException implements ClientSafe {
            #[\Override]
            public function clientMessage(): string
            {
                return 'Shown only where the model allows it.';
            }
        };

        self::assertSame('The ledger is slow; the invoice may still be issued.', Failure::of($late)->message);
        self::assertSame('The service is temporarily unavailable; try again later.', Failure::of($down)->message);
    }

    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function clientSafeServerFaults(): iterable
    {
        yield 'configuration' => [static fn(): Throwable => new class (InvoiceCode::TaxRateUnset, 'Tax rate unset in /etc/app.ini.') extends ConfigurationException implements ClientSafe {
            #[\Override]
            public function clientMessage(): string
            {
                return 'Never shown for a fault of the server.';
            }
        }];
        yield 'container failure' => [static fn(): Throwable => new class (InvoiceCode::GatewayUnbuildable, 'Gateway factory failed.') extends ContainerException implements ClientSafe {
            #[\Override]
            public function clientMessage(): string
            {
                return 'Never shown for a fault of the server.';
            }
        }];
        yield 'no family' => [static fn(): Throwable => new class ('No family at all.') extends \RuntimeException implements ClientSafe {
            #[\Override]
            public function clientMessage(): string
            {
                return 'Never shown for a fault of the server.';
            }
        }];
    }

    /**
     * @param Closure(): Throwable $build
     */
    #[Test]
    #[DataProvider('clientSafeServerFaults')]
    #[Group('fail-closed')]
    public function aClientSafeTextNeverReplacesTheGenericTextOfAFaultOfTheServer(Closure $build): void
    {
        self::assertSame('The server could not complete the request.', Failure::of($build())->message);
    }

    #[Test]
    public function theDelayComesFromAnExhaustedQuotaOrAnOpenCircuit(): void
    {
        $circuit = new class (30) extends \RuntimeException implements CallNotPermittedException {
            public function __construct(public readonly ?int $retryAfterSeconds)
            {
                parent::__construct('The circuit is open.');
            }
        };

        self::assertSame(12, Failure::of(QuotaUsedUpException::forTheMinute(12))->retryAfterSeconds);
        self::assertNull(Failure::of(QuotaUsedUpException::forTheMinute(null))->retryAfterSeconds);
        self::assertSame(30, Failure::of($circuit)->retryAfterSeconds);
        self::assertInstanceOf(Runtime::class, $circuit);
        self::assertNull(Failure::of(InvoiceNotFoundException::forNumber())->retryAfterSeconds);
    }

    #[Test]
    public function anInvalidResultBecomesAValidationFailureWithEveryError(): void
    {
        $errors = [self::error('email', 'required', 'The email is required.'), self::error('age', 'min', 'The age must be at least 18.')];
        $failure = Failure::invalid(self::validationResult($errors));

        self::assertSame(Category::Validation, $failure->category);
        self::assertSame('The request content is invalid.', $failure->message);
        self::assertSame($errors, $failure->violations);
        self::assertNull($failure->code);
        self::assertNull($failure->retryAfterSeconds);
        self::assertNull($failure->cause);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aValidResultIsNoFailure(): void
    {
        $this->expectException(ValidResultIsNoFailureException::class);
        $this->expectExceptionCode(1505);
        $this->expectExceptionMessage('[EX_1505] A validation failure is built from a result that is not valid; this one has no error.');

        Failure::invalid(self::validationResult([]));
    }

    #[Test]
    public function aDeniedDecisionBecomesAResourceExhaustedFailureThatWaits(): void
    {
        $failure = Failure::rateLimited(self::decision(allowed: false, retryAfter: 7));

        self::assertSame(Category::ResourceExhausted, $failure->category);
        self::assertSame('Too many requests; try again later.', $failure->message);
        self::assertSame(7, $failure->retryAfterSeconds);
        self::assertSame([], $failure->violations);
        self::assertNull($failure->code);
        self::assertNull($failure->cause);
        self::assertSame(1, Failure::rateLimited(self::decision(allowed: false, retryAfter: 0))->retryAfterSeconds);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anAllowedDecisionIsNoFailure(): void
    {
        $this->expectException(AllowedDecisionIsNoFailureException::class);
        $this->expectExceptionCode(1506);
        $this->expectExceptionMessage('[EX_1506] A rate-limit failure is built from a decision that denies the call; this one allows it.');

        Failure::rateLimited(self::decision(allowed: true, retryAfter: 0));
    }

    private static function error(string $field, string $code, string $message): ValidationError
    {
        return new readonly class ($field, $code, $message) implements ValidationError {
            public function __construct(public string $field, public string $code, public string $message) {}
        };
    }

    /**
     * @param list<ValidationError> $errors
     */
    private static function validationResult(array $errors): ValidationResult
    {
        return new readonly class ($errors) implements ValidationResult {
            public bool $isValid;

            /** @param list<ValidationError> $errors */
            public function __construct(public array $errors)
            {
                $this->isValid = $errors === [];
            }
        };
    }

    private static function decision(bool $allowed, int $retryAfter): RateLimitDecision
    {
        return new readonly class ($allowed, $retryAfter) implements RateLimitDecision {
            public int $limit;

            public int $remaining;

            public int $resetAfter;

            public function __construct(public bool $allowed, public int $retryAfter)
            {
                $this->limit = 60;
                $this->remaining = $allowed ? 1 : 0;
                $this->resetAfter = 60;
            }
        };
    }
}
