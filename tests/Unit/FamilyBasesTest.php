<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Unit;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Conflict;
use KaririCode\Contract\Exception\ContainerFailure;
use KaririCode\Contract\Exception\DeadlineExceeded;
use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\PermissionDenied;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Unauthenticated;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Exception\CarriesErrorCode;
use KaririCode\Exception\CodeBlock;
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
use KaririCode\Exception\UnauthenticatedException;
use KaririCode\Exception\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

#[CoversClass(ValidationException::class)]
#[CoversClass(NotFoundException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(ProtocolException::class)]
#[CoversClass(ContainerException::class)]
#[CoversClass(RuntimeException::class)]
#[CoversClass(UnauthenticatedException::class)]
#[CoversClass(PermissionDeniedException::class)]
#[CoversClass(ConflictException::class)]
#[CoversClass(ResourceExhaustedException::class)]
#[CoversClass(DeadlineExceededException::class)]
#[UsesTrait(CarriesErrorCode::class)]
#[UsesClass(CodeBlock::class)]
final class FamilyBasesTest extends TestCase
{
    /**
     * Each base extends the SPL class that kariricode/contract's docblock
     * example gives for its family, and implements that family only; the
     * bases of the three subfamilies of Runtime belong to Runtime.
     *
     * @return iterable<string, array{class-string, class-string, class-string}>
     */
    public static function bases(): iterable
    {
        yield 'Validation' => [ValidationException::class, \DomainException::class, Validation::class];
        yield 'NotFound' => [NotFoundException::class, \OutOfBoundsException::class, NotFound::class];
        yield 'Configuration' => [ConfigurationException::class, \InvalidArgumentException::class, Configuration::class];
        yield 'Protocol' => [ProtocolException::class, \UnexpectedValueException::class, Protocol::class];
        yield 'ContainerFailure' => [ContainerException::class, \LogicException::class, ContainerFailure::class];
        yield 'Runtime' => [RuntimeException::class, \RuntimeException::class, Runtime::class];
        yield 'Unauthenticated' => [UnauthenticatedException::class, \RuntimeException::class, Unauthenticated::class];
        yield 'PermissionDenied' => [PermissionDeniedException::class, \RuntimeException::class, PermissionDenied::class];
        yield 'Conflict' => [ConflictException::class, \RuntimeException::class, Conflict::class];
        yield 'ResourceExhausted' => [ResourceExhaustedException::class, \RuntimeException::class, ResourceExhausted::class];
        yield 'DeadlineExceeded' => [DeadlineExceededException::class, \RuntimeException::class, DeadlineExceeded::class];
    }

    /**
     * @param class-string $base
     * @param class-string $parent
     * @param class-string $family
     */
    #[Test]
    #[DataProvider('bases')]
    public function extendsTheSplParentAndImplementsOneFamily(string $base, string $parent, string $family): void
    {
        $type = new ReflectionClass($base);
        $families = [Validation::class, NotFound::class, Configuration::class, Protocol::class, ContainerFailure::class, Runtime::class, Unauthenticated::class, PermissionDenied::class];

        self::assertTrue($type->isAbstract(), $base);
        self::assertSame($parent, $type->getParentClass() === false ? null : $type->getParentClass()->getName());
        self::assertTrue($type->implementsInterface($family), $base);
        self::assertCount(1, array_intersect($families, $type->getInterfaceNames()), $base . ' belongs to one family');
        self::assertTrue($type->implementsInterface(ExceptionInterface::class));
        self::assertSame([CarriesErrorCode::class], $type->getTraitNames());
    }

    /**
     * @return iterable<string, array{\Throwable, class-string, string, int}>
     */
    public static function concreteExceptions(): iterable
    {
        $previous = new \JsonException('Syntax error');

        yield 'Validation' => [NegativeAmountException::belowZero(), ValidationException::class, '[IV_7200] An invoice amount cannot be negative.', 7200];
        yield 'NotFound' => [InvoiceNotFoundException::forNumber(), NotFoundException::class, '[IV_7210] No invoice has that number.', 7210];
        yield 'Configuration' => [TaxRateException::unset(), ConfigurationException::class, '[IV_7220] Set invoice.tax_rate before issuing invoices.', 7220];
        yield 'Protocol' => [MalformedPayloadException::notJson($previous), ProtocolException::class, '[IV_7230] The invoice payload is not valid JSON.', 7230];
        yield 'ContainerFailure' => [GatewayUnbuildableException::factoryFailed($previous), ContainerException::class, '[IV_7240] The payment gateway factory failed.', 7240];
        yield 'Runtime' => [LedgerUnavailableException::unreachable($previous), RuntimeException::class, '[IV_7250] The ledger store is unreachable.', 7250];
        yield 'Unauthenticated' => [SessionExpiredException::afterIdleTimeout(), UnauthenticatedException::class, '[IV_7260] The session expired after the idle timeout.', 7260];
        yield 'PermissionDenied' => [TenantSuspendedException::forBilling(), PermissionDeniedException::class, '[IV_7265] The tenant is suspended and may not issue invoices.', 7265];
        yield 'Conflict' => [InvoiceChangedException::sinceRead(), ConflictException::class, '[IV_7270] The invoice changed after it was read.', 7270];
        yield 'ResourceExhausted' => [QuotaUsedUpException::forTheMinute(12), ResourceExhaustedException::class, '[IV_7275] The invoice quota of the minute is used up.', 7275];
        yield 'DeadlineExceeded' => [LedgerTimedOutException::afterLimit(), DeadlineExceededException::class, '[IV_7280] The ledger did not answer within its time limit.', 7280];
    }

    /**
     * @param class-string $base
     */
    #[Test]
    #[DataProvider('concreteExceptions')]
    public function aComponentExceptionCarriesItsCode(\Throwable $exception, string $base, string $message, int $code): void
    {
        self::assertInstanceOf($base, $exception);
        self::assertInstanceOf(ExceptionInterface::class, $exception);
        self::assertSame($message, $exception->getMessage());
        self::assertSame($code, $exception->getCode());
        self::assertSame(InvoiceCode::from($code), (new \ReflectionProperty($exception, 'errorCode'))->getValue($exception));
    }

    #[Test]
    public function theSubfamiliesOfRuntimeAreCaughtAsRuntimeAndTheOthersAreNot(): void
    {
        $caught = [];
        $failures = [
            InvoiceChangedException::sinceRead(),
            QuotaUsedUpException::forTheMinute(1),
            LedgerTimedOutException::afterLimit(),
            SessionExpiredException::afterIdleTimeout(),
            TenantSuspendedException::forBilling(),
        ];

        foreach ($failures as $failure) {
            try {
                throw $failure;
            } catch (Runtime $runtime) {
                $caught[] = $runtime->getCode();
            } catch (ExceptionInterface $other) {
                $caught[] = -$other->getCode();
            }
        }

        self::assertSame([7270, 7275, 7280, -7260, -7265], $caught);
    }

    #[Test]
    public function anExhaustedQuotaKeepsItsDelayAndNeverWaitsLessThanOneSecond(): void
    {
        self::assertSame(12, QuotaUsedUpException::forTheMinute(12)->retryAfterSeconds);
        self::assertSame(1, QuotaUsedUpException::forTheMinute(1)->retryAfterSeconds);
        self::assertSame(1, QuotaUsedUpException::forTheMinute(0)->retryAfterSeconds);
        self::assertSame(1, QuotaUsedUpException::forTheMinute(-5)->retryAfterSeconds);
        self::assertNull(QuotaUsedUpException::forTheMinute(null)->retryAfterSeconds);
    }

    #[Test]
    public function anExhaustedQuotaChainsThePreviousException(): void
    {
        self::assertSame('counter at 60', QuotaUsedUpException::forTheMinute(12)->getPrevious()?->getMessage());
    }
}
