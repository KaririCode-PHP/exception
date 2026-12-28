<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Unit;

use KaririCode\Exception\CarriesErrorCode;
use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\RuntimeException;
use KaririCode\Exception\Tests\Fixture\InvoiceCode;
use KaririCode\Exception\Tests\Fixture\InvoiceFactory;
use KaririCode\Exception\Tests\Fixture\LedgerUnavailableException;
use KaririCode\Exception\Tests\Fixture\LegacyInvoiceException;
use KaririCode\Exception\Tests\Fixture\NegativeAmountException;
use KaririCode\Exception\Tests\Fixture\PrefixProbe;
use KaririCode\Exception\Tests\Fixture\ProbePrefixCode;
use KaririCode\Exception\Tests\Fixture\StringBackedCode;
use KaririCode\Exception\ValidationException;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversTrait(CarriesErrorCode::class)]
#[UsesClass(ValidationException::class)]
#[UsesClass(RuntimeException::class)]
#[UsesClass(CodeBlock::class)]
final class CarriesErrorCodeTest extends TestCase
{
    #[Test]
    public function tagsTheMessageWithPrefixAndCode(): void
    {
        $exception = NegativeAmountException::belowZero();

        self::assertSame('[IV_7200] An invoice amount cannot be negative.', $exception->getMessage());
        self::assertSame(7200, $exception->getCode());
        self::assertSame(InvoiceCode::AmountBelowZero, $exception->errorCode);
        self::assertNull($exception->getPrevious());
    }

    #[Test]
    public function chainsThePreviousException(): void
    {
        $driver = new \RuntimeException('connection refused');
        $exception = LedgerUnavailableException::unreachable($driver);

        self::assertSame($driver, $exception->getPrevious());
        self::assertSame('[IV_7250] The ledger store is unreachable.', $exception->getMessage());
        self::assertSame(7250, $exception->getCode());
    }

    #[Test]
    public function servesAComponentThatKeepsItsOwnRootClass(): void
    {
        $exception = LegacyInvoiceException::failed();

        self::assertSame('[IV_7299] The legacy invoice job failed.', $exception->getMessage());
        self::assertSame(7299, $exception->getCode());
        self::assertSame(InvoiceCode::LegacyFailure, $exception->errorCode);
    }

    #[Test]
    #[Group('fail-closed')]
    public function onlyTheBaseWritesTheErrorCode(): void
    {
        $exception = NegativeAmountException::belowZero();

        $this->expectException(\Error::class);
        $this->expectExceptionMessage('Cannot modify private(set) property');

        // The assignment is the point of the test: PHP itself must refuse it.
        $exception->errorCode = InvoiceCode::TaxRateUnset; // @phpstan-ignore assign.propertyPrivateSet
    }

    #[Test]
    public function survivesSerialization(): void
    {
        $copy = unserialize(serialize(NegativeAmountException::belowZero()));

        self::assertInstanceOf(NegativeAmountException::class, $copy);
        self::assertSame(InvoiceCode::AmountBelowZero, $copy->errorCode);
        self::assertSame('[IV_7200] An invoice amount cannot be negative.', $copy->getMessage());
    }

    #[Test]
    public function aStringBackedCodeKeepsItsTagButCodeZero(): void
    {
        $exception = LedgerUnavailableException::coded(StringBackedCode::Only);

        self::assertSame('[SB_7200] Coded.', $exception->getMessage());
        self::assertSame(0, $exception->getCode());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unsafeCharacters(): iterable
    {
        yield 'line feed' => ["a\nb", 'a\nb'];
        yield 'carriage return' => ["a\rb", 'a\rb'];
        yield 'tab' => ["a\tb", 'a\tb'];
        yield 'NUL' => ["a\0b", 'a\u0000b'];
        yield 'escape' => ["a\x1Bb", 'a\u001bb'];
        yield 'unit separator' => ["a\x1Fb", 'a\u001fb'];
        yield 'DEL' => ["a\x7Fb", 'a\u007fb'];
        yield 'C1 first' => ["a\u{80}b", 'a\u0080b'];
        yield 'next line' => ["a\u{85}b", 'a\u0085b'];
        yield 'C1 last' => ["a\u{9F}b", 'a\u009fb'];
        yield 'arabic letter mark' => ["a\u{61C}b", 'a\u061cb'];
        yield 'left-to-right mark' => ["a\u{200E}b", 'a\u200eb'];
        yield 'right-to-left mark' => ["a\u{200F}b", 'a\u200fb'];
        yield 'line separator' => ["a\u{2028}b", 'a\u2028b'];
        yield 'paragraph separator' => ["a\u{2029}b", 'a\u2029b'];
        yield 'left-to-right embedding' => ["a\u{202A}b", 'a\u202ab'];
        yield 'right-to-left override' => ["a\u{202E}b", 'a\u202eb'];
        yield 'left-to-right isolate' => ["a\u{2066}b", 'a\u2066b'];
        yield 'pop directional isolate' => ["a\u{2069}b", 'a\u2069b'];
        yield 'invalid UTF-8' => ["a\xC3\x28b", "a\u{FFFD}(b"];
        yield 'a forged log line' => ["x\n[IV_7200] fake", 'x\n[IV_7200] fake'];
    }

    #[Test]
    #[DataProvider('unsafeCharacters')]
    #[Group('fail-closed')]
    public function neutralisesTextThatCouldForgeALogLine(string $text, string $expected): void
    {
        self::assertSame('[IV_7200] ' . $expected, NegativeAmountException::withText($text)->getMessage());
    }

    #[Test]
    #[Group('fail-closed')]
    public function everySpecifiedControlIsNeutralisedWithoutBreakingJson(): void
    {
        $codePoints = [...range(0x00, 0x1F), ...range(0x7F, 0x9F), 0x61C, 0x200E, 0x200F,
            ...range(0x2028, 0x202E), ...range(0x2066, 0x2069)];

        foreach ($codePoints as $codePoint) {
            $character = json_decode(sprintf('"\u%04x"', $codePoint), flags: JSON_THROW_ON_ERROR);
            self::assertIsString($character);
            $message = NegativeAmountException::withText('a' . $character . 'b')->getMessage();

            self::assertStringNotContainsString($character, $message);
            self::assertSame($message, json_decode(json_encode($message, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR));
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aMalformedPrefixCannotForgeALineOrBreakJson(): void
    {
        $previous = PrefixProbe::$prefix;

        try {
            PrefixProbe::$prefix = "PP\n\u{202E}\xC3\x28";
            $message = LedgerUnavailableException::coded(ProbePrefixCode::Only)->getMessage();

            self::assertSame("[PP\\n\\u202e\u{FFFD}(_7200] Coded.", $message);
            self::assertSame($message, json_decode(json_encode($message, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR));
        } finally {
            PrefixProbe::$prefix = $previous;
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function safeText(): iterable
    {
        yield 'plain' => ['Quota must be at least 1.'];
        yield 'class names keep their backslashes' => ['App\\Domain\\Invoice'];
        yield 'quotes and slashes' => ['"a" / \'b\''];
        yield 'accented letters' => ['Configuração inválida: ação'];
        yield 'emoji and CJK' => ['日本語 ✓ 😀'];
        yield 'neighbours of the escaped ranges' => ["\u{A0}\u{61B}\u{61D}\u{200D}\u{2027}\u{202F}\u{2065}\u{206A}"];
        yield 'empty' => [''];
    }

    #[Test]
    #[DataProvider('safeText')]
    public function leavesSafeTextAlone(string $text): void
    {
        self::assertSame('[IV_7200] ' . $text, NegativeAmountException::withText($text)->getMessage());
    }

    #[Test]
    public function quotesAnIdentifierAsAJsonLiteral(): void
    {
        self::assertSame('"api"', NegativeAmountException::quoted('api'));
        self::assertSame('"api\n"', NegativeAmountException::quoted("api\n"));
        self::assertSame('"say \"hi\""', NegativeAmountException::quoted('say "hi"'));
        self::assertSame('"App\\\\Store"', NegativeAmountException::quoted('App\\Store'));
        self::assertSame('"a/b"', NegativeAmountException::quoted('a/b'));
        self::assertSame('"ação"', NegativeAmountException::quoted('ação'));
        self::assertSame("\"a\u{FFFD}(\"", NegativeAmountException::quoted("a\xC3\x28"));
        self::assertSame('""', NegativeAmountException::quoted(''));
    }

    #[Test]
    public function quoteCutsLongIdentifiersAfter128Characters(): void
    {
        $exact = str_repeat('a', 128);
        $long = str_repeat('a', 129);
        $multibyte = str_repeat('ç', 128);

        self::assertSame('"' . $exact . '"', NegativeAmountException::quoted($exact));
        self::assertSame('"' . $exact . '…"', NegativeAmountException::quoted($long));
        self::assertSame('"' . $multibyte . '"', NegativeAmountException::quoted($multibyte));
        self::assertSame('"' . $multibyte . '…"', NegativeAmountException::quoted($multibyte . 'ç'));
        self::assertSame('"' . str_repeat('a', 127) . '\n…"', NegativeAmountException::quoted(str_repeat('a', 127) . "\n\n"));
    }

    #[Test]
    public function printableAsciiPassesUntouched(): void
    {
        $printable = implode('', array_map(chr(...), range(0x20, 0x7E)));

        self::assertSame('[IV_7200] ' . $printable, NegativeAmountException::withText($printable)->getMessage());
    }

    #[Test]
    public function theFullPathLeavesEveryPrintableAsciiCharacterAlone(): void
    {
        // The trailing line feed forces the regex path; if the escaped set ever
        // took a printable ASCII character, the shortcut for such text would
        // be wrong and this would fail.
        for ($byte = 0x20; $byte <= 0x7E; ++$byte) {
            self::assertSame(
                '[IV_7200] ' . chr($byte) . '\n',
                NegativeAmountException::withText(chr($byte) . "\n")->getMessage(),
            );
        }
    }

    #[Test]
    public function pointsFileAndLineAtTheCallerOfANamedConstructor(): void
    {
        $line = __LINE__ + 1;
        $exception = NegativeAmountException::belowZero();

        self::assertSame(__FILE__, $exception->getFile());
        self::assertSame($line, $exception->getLine());
    }

    #[Test]
    public function keepsTheNamedConstructorAsTraceFrameZero(): void
    {
        $frame = NegativeAmountException::belowZero()->getTrace()[0];

        self::assertSame('belowZero', $frame['function']);
        self::assertSame(NegativeAmountException::class, $frame['class'] ?? null);
    }

    #[Test]
    public function keepsTheLineOfNewForADirectConstruction(): void
    {
        $line = __LINE__ + 1;
        $exception = new NegativeAmountException(InvoiceCode::AmountBelowZero, 'Direct.');

        self::assertSame(__FILE__, $exception->getFile());
        self::assertSame($line, $exception->getLine());
    }

    #[Test]
    public function keepsTheLineOfNewWhenPhpItselfCallsTheNamedConstructor(): void
    {
        // Called from array_map(), frame #0 has no caller line to copy.
        [$exception] = array_map(NegativeAmountException::belowZero(...), [0]);
        $method = new \ReflectionMethod(NegativeAmountException::class, 'belowZero');

        self::assertSame($method->getFileName(), $exception->getFile());
        self::assertGreaterThan($method->getStartLine(), $exception->getLine());
        self::assertLessThan($method->getEndLine(), $exception->getLine());
    }

    #[Test]
    public function aStaticMethodOfAnotherClassIsNotANamedConstructor(): void
    {
        $exception = InvoiceFactory::negativeAmount();
        $method = new \ReflectionMethod(InvoiceFactory::class, 'negativeAmount');

        self::assertSame($method->getFileName(), $exception->getFile());
        self::assertGreaterThan($method->getStartLine(), $exception->getLine());
        self::assertLessThan($method->getEndLine(), $exception->getLine());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aQuotedIdentifierStaysSafeInsideTheMessage(): void
    {
        $name = NegativeAmountException::quoted("store\u{202E}1\n");

        self::assertSame('[IV_7200] Store "store\u202e1\n" is unknown.', NegativeAmountException::withText("Store {$name} is unknown.")->getMessage());
    }
}
