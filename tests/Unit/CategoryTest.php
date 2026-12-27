<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Unit;

use Closure;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Conflict;
use KaririCode\Contract\Exception\DeadlineExceeded;
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\PermissionDenied;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Unauthenticated;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Contract\Resilience\CallNotPermittedException;
use KaririCode\Exception\CarriesErrorCode;
use KaririCode\Exception\Category;
use KaririCode\Exception\ConfigurationException;
use KaririCode\Exception\ConflictException;
use KaririCode\Exception\ContainerException;
use KaririCode\Exception\DeadlineExceededException;
use KaririCode\Exception\NotFoundException;
use KaririCode\Exception\PermissionDeniedException;
use KaririCode\Exception\ProtocolException;
use KaririCode\Exception\ResourceExhaustedException;
use KaririCode\Exception\RuntimeException;
use KaririCode\Exception\Tests\Fixture\GatewayUnbuildableException;
use KaririCode\Exception\Tests\Fixture\InvoiceChangedException;
use KaririCode\Exception\Tests\Fixture\InvoiceNotFoundException;
use KaririCode\Exception\Tests\Fixture\LedgerTimedOutException;
use KaririCode\Exception\Tests\Fixture\LedgerUnavailableException;
use KaririCode\Exception\Tests\Fixture\MalformedPayloadException;
use KaririCode\Exception\Tests\Fixture\NegativeAmountException;
use KaririCode\Exception\Tests\Fixture\QuotaUsedUpException;
use KaririCode\Exception\Tests\Fixture\SessionExpiredException;
use KaririCode\Exception\Tests\Fixture\TaxRateException;
use KaririCode\Exception\Tests\Fixture\TenantSuspendedException;
use KaririCode\Exception\Tests\Fixture\UnboundServiceException;
use KaririCode\Exception\UnauthenticatedException;
use KaririCode\Exception\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use Throwable;

#[CoversClass(Category::class)]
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
final class CategoryTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, Category}>
     */
    public static function failures(): iterable
    {
        yield 'validation' => [static fn(): Throwable => NegativeAmountException::belowZero(), Category::Validation];
        yield 'protocol' => [static fn(): Throwable => MalformedPayloadException::notJson(new \JsonException('Syntax error')), Category::Protocol];
        yield 'not found' => [static fn(): Throwable => InvoiceNotFoundException::forNumber(), Category::NotFound];
        yield 'unauthenticated' => [static fn(): Throwable => SessionExpiredException::afterIdleTimeout(), Category::Unauthenticated];
        yield 'permission denied' => [static fn(): Throwable => TenantSuspendedException::forBilling(), Category::PermissionDenied];
        yield 'conflict' => [static fn(): Throwable => InvoiceChangedException::sinceRead(), Category::Conflict];
        yield 'resource exhausted' => [static fn(): Throwable => QuotaUsedUpException::forTheMinute(12), Category::ResourceExhausted];
        yield 'deadline exceeded' => [static fn(): Throwable => LedgerTimedOutException::afterLimit(), Category::DeadlineExceeded];
        yield 'runtime' => [static fn(): Throwable => LedgerUnavailableException::unreachable(new \RuntimeException('Connection refused.')), Category::Runtime];
        yield 'configuration' => [static fn(): Throwable => TaxRateException::unset(), Category::Configuration];
        yield 'container failure' => [static fn(): Throwable => GatewayUnbuildableException::factoryFailed(new \LogicException('cycle')), Category::ContainerFailure];
        yield 'no family' => [static fn(): Throwable => new \LogicException('not an ecosystem failure'), Category::Internal];
        yield 'an error of the engine' => [static fn(): Throwable => new \TypeError('wrong type'), Category::Internal];
    }

    /**
     * @param Closure(): Throwable $build
     */
    #[Test]
    #[DataProvider('failures')]
    public function eachFamilyHasItsCategory(Closure $build, Category $expected): void
    {
        self::assertSame($expected, Category::of($build()));
    }

    #[Test]
    public function anOpenCircuitIsARuntimeFault(): void
    {
        $rejection = new class (30) extends \RuntimeException implements CallNotPermittedException {
            public function __construct(public readonly ?int $retryAfterSeconds)
            {
                parent::__construct('The circuit is open.');
            }
        };

        self::assertSame(Category::Runtime, Category::of($rejection));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aLookupThePsr11ContainerCouldNotSatisfyIsAFaultOfTheServer(): void
    {
        $unbound = UnboundServiceException::forId();

        self::assertInstanceOf(NotFound::class, $unbound);
        self::assertSame(Category::ContainerFailure, Category::of($unbound));
    }

    /**
     * @return iterable<string, array{Closure(): Throwable, Category}>
     */
    public static function twoFamilies(): iterable
    {
        yield 'validation and configuration' => [static fn(): Throwable => new class ('x') extends \RuntimeException implements Validation, Configuration {}, Category::Configuration];
        yield 'validation and runtime' => [static fn(): Throwable => new class ('x') extends \RuntimeException implements Validation, Runtime {}, Category::Runtime];
        yield 'conflict and deadline exceeded' => [static fn(): Throwable => new class ('x') extends \RuntimeException implements Conflict, DeadlineExceeded {}, Category::DeadlineExceeded];
        yield 'resource exhausted and deadline exceeded' => [static fn(): Throwable => new class ('x') extends \RuntimeException implements ResourceExhausted, DeadlineExceeded {
            public ?int $retryAfterSeconds {
                get => 7;
            }
        }, Category::DeadlineExceeded];
        yield 'not found and permission denied' => [static fn(): Throwable => new class ('x') extends \RuntimeException implements NotFound, PermissionDenied {}, Category::PermissionDenied];
        yield 'permission denied and unauthenticated' => [static fn(): Throwable => new class ('x') extends \RuntimeException implements PermissionDenied, Unauthenticated {}, Category::Unauthenticated];
    }

    /**
     * @param Closure(): Throwable $build
     */
    #[Test]
    #[DataProvider('twoFamilies')]
    #[Group('fail-closed')]
    public function aThrowableWithTwoFamiliesTakesTheOneThatFailsClosed(Closure $build, Category $expected): void
    {
        self::assertSame($expected, Category::of($build()));
    }

    /**
     * @return iterable<string, array{Category, bool}>
     */
    public static function faults(): iterable
    {
        foreach ([Category::Validation, Category::Protocol, Category::NotFound, Category::Unauthenticated, Category::PermissionDenied, Category::Conflict, Category::ResourceExhausted] as $category) {
            yield $category->name => [$category, true];
        }

        foreach ([Category::DeadlineExceeded, Category::Runtime, Category::Configuration, Category::ContainerFailure, Category::Internal] as $category) {
            yield $category->name => [$category, false];
        }
    }

    #[Test]
    #[DataProvider('faults')]
    public function onlyTheFaultsACallerCanActOnAreClientFaults(Category $category, bool $expected): void
    {
        self::assertSame($expected, $category->isClientFault());
    }

    #[Test]
    public function theValuesAreTheNamesALogLineOrAGraphQlCodeCarries(): void
    {
        self::assertSame(
            ['VALIDATION', 'PROTOCOL', 'NOT_FOUND', 'UNAUTHENTICATED', 'PERMISSION_DENIED', 'CONFLICT', 'RESOURCE_EXHAUSTED', 'DEADLINE_EXCEEDED', 'RUNTIME', 'CONFIGURATION', 'CONTAINER_FAILURE', 'INTERNAL'],
            array_map(static fn(Category $category): string => $category->value, Category::cases()),
        );
    }
}
