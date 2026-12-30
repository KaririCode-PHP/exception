# KaririCode Exception

[![CI](https://github.com/KaririCode-PHP/exception/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/exception/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/exception)](https://packagist.org/packages/kariricode/exception)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.12.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.12.0)

Base classes for the exception families of kariricode/contract, with registered error codes and log-safe messages.

Every component ends up writing the same exception code: which SPL class to extend, how to number the errors, how to keep a hostile value from forging a log line, and what the caller may read. This package does that part once. With it you can give an invoicing or payment component its own numbered exceptions, let an HTTP, gRPC or console edge answer any failure from one classification, return every field error of a rejected form, and fail a test when an error code leaves its range.

It works in any PHP 8.4 project, with or without the KaririCode Framework, and needs no running service; its only dependency is the interface package [kariricode/contract](https://github.com/KaririCode-PHP/contract).

[Português](README.pt-br.md)

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Safe messages](#safe-messages)
- [A component-wide catch type](#a-component-wide-catch-type)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Upgrading](#upgrading)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

A failure has a family, which says what it means (invalid input, not found, a dependency that is down), and a code, which says exactly which rule broke. Your component writes one small final class per failure on the base of its family. The edge of the application reads the family and never needs to know the component.

| You want to | Use | See |
|---|---|---|
| Throw coded exceptions from a domain or a library | a family base and an `ErrorCode` enum | [One final class per failure](#one-final-class-per-failure) |
| Answer any `Throwable` in an API, a worker or a command without leaking internals | `Failure::of()` | [One failure for every protocol](#one-failure-for-every-protocol) |
| Return all the field errors of a rejected form | `Failure::invalid()` | [One failure for every protocol](#one-failure-for-every-protocol) |
| Tell a throttled caller how long to wait | `Failure::rateLimited()` | [One failure for every protocol](#one-failure-for-every-protocol) |
| Put a name that came from outside in a message | `self::quote()` | [Safe messages](#safe-messages) |
| Stop two components from using the same code | `ErrorCodeTable` and the registry | [Check the table in your conformance suite](#check-the-table-in-your-conformance-suite) |
| Catch everything one component throws | a marker interface, or the trait on your own root class | [A component-wide catch type](#a-component-wide-catch-type) |

The boundaries: the protocol package or the application turns a `Failure` into a response and writes the log; in KaririCode, http, rest-api, graphql, grpc, websocket, sse, console and queue read this classification. Catching what no edge caught is the work of [kariricode/error-handling](https://github.com/KaririCode-PHP/error-handling). The bases are optional: your own classes may implement the interfaces of `kariricode/contract` directly, and `Failure` classifies them the same way.

## Features

- **[Eleven family bases](#catch-by-family-at-the-edge).** Validation, protocol, not found, unauthenticated, permission denied, conflict, resource exhausted, deadline exceeded, runtime, configuration and container failure. Each extends a fitting SPL exception, so a `catch` of the SPL type still works. A conflict, an exhausted quota and a deadline are also runtime failures.
- **[One classification](#one-failure-for-every-protocol).** Twelve categories: one per family, and `Internal` for a `Throwable` without one. `Category` also says whether the caller can act on the failure. When a `Throwable` mixes a fault of the server with one of the caller, the fault of the server wins.
- **[Text for the caller, cause for the logs](#one-failure-for-every-protocol).** A `Failure` carries the text a caller may read, the code, the field errors and the seconds to wait. Faults of the server get a generic text and no code; the original exception stays available for the logs. Where the family allows it, an exception supplies its own public text through `ClientSafe`.
- **[Error codes as enums](#declare-your-codes).** One int-backed enum per component, with a prefix and a block of codes. One construction in a test checks the prefix and every case.
- **[Registry of blocks](CODE-BLOCKS.md).** The block of every KaririCode component, shipped with the package in a stable table format that a test can read, with a block reserved for examples.
- **[Log-safe messages](#safe-messages).** Every message opens with its code, `[IV_7250]`. Control characters, line separators and bidirectional controls are escaped, and invalid UTF-8 is replaced.
- **[Trait for an existing hierarchy](#a-component-wide-catch-type).** `CarriesErrorCode` gives the same code and message rules to a class that must keep its own parent.

## Requirements

- PHP ^8.4
- [kariricode/contract](https://github.com/KaririCode-PHP/contract) ^2.14.1 || ^3.0

## Installation

```bash
composer require kariricode/exception:^3.0
```

## Usage

### Quickstart

From your Composer project root, save the following complete program as
`quickstart.php` and run `php quickstart.php`. It declares a component error code,
throws a fixed-code exception, and handles it by its contract family.

```php
<?php

declare(strict_types=1);

require_once 'vendor/autoload.php';

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException;

enum QuickstartCode: int implements ErrorCode
{
    case InvalidAmount = 7200;

    public static function prefix(): string
    {
        return 'IV';
    }

    public static function block(): CodeBlock
    {
        return new CodeBlock(7200, 7299);
    }
}

final class InvalidAmountException extends ValidationException
{
    private function __construct()
    {
        parent::__construct(
            errorCode: QuickstartCode::InvalidAmount,
            message: 'An invoice amount cannot be negative.',
        );
    }

    public static function belowZero(): self
    {
        return new self();
    }
}

try {
    throw InvalidAmountException::belowZero();
} catch (\KaririCode\Contract\Exception\Validation $failure) {
    assert($failure->getCode() === 7200);
    assert($failure->getMessage() === '[IV_7200] An invoice amount cannot be negative.');

    echo $failure->getMessage(), PHP_EOL;
}
```

The program prints `[IV_7200] An invoice amount cannot be negative.` The
example uses the block reserved for documentation; use your own block in
production.

### Declare your codes

Claim a block in [`CODE-BLOCKS.md`](CODE-BLOCKS.md), then list the codes in one enum:

```php
use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

enum InvoiceCode: int implements ErrorCode
{
    case AmountBelowZero = 7200;
    case InvoiceMissing = 7210;
    case LedgerUnreachable = 7250;

    public static function prefix(): string
    {
        return 'IV';
    }

    public static function block(): CodeBlock
    {
        return new CodeBlock(7200, 7299);
    }
}
```

The examples use 7200–7299, the block the registry reserves for documentation.

### One final class per failure

Extend the base of the right family. The constructor is private and fixes the code, so only the named constructors build the exception; each states one rule the failure breaks, in a fixed text that never repeats the rejected value (errata E-047). What a handler needs is a typed property, never a value parsed back out of the message (Specification 4.8.0 §8.4).

```php
use KaririCode\Exception\NotFoundException;
use KaririCode\Exception\RuntimeException;
use KaririCode\Exception\ValidationException;

final class NegativeAmountException extends ValidationException
{
    private function __construct(string $rule)
    {
        parent::__construct(errorCode: InvoiceCode::AmountBelowZero, message: $rule);
    }

    public static function belowZero(): self
    {
        return new self('An invoice amount cannot be negative.');
    }
}

assert((new \ReflectionClass(NegativeAmountException::class))->getConstructor()->isPrivate());

final class InvoiceNotFoundException extends NotFoundException
{
    private function __construct(string $rule)
    {
        parent::__construct(errorCode: InvoiceCode::InvoiceMissing, message: $rule);
    }

    public static function forNumber(): self
    {
        return new self('No invoice has that number.');
    }
}

assert((new \ReflectionClass(InvoiceNotFoundException::class))->getConstructor()->isPrivate());

final class LedgerUnavailableException extends RuntimeException
{
    private function __construct(string $rule, \Throwable $previous)
    {
        parent::__construct(errorCode: InvoiceCode::LedgerUnreachable, message: $rule, previous: $previous);
    }

    public static function unreachable(\Throwable $previous): self
    {
        return new self('The ledger store is unreachable.', $previous);
    }
}

assert((new \ReflectionClass(LedgerUnavailableException::class))->getConstructor()->isPrivate());
```

Build it where it is thrown, `throw NegativeAmountException::belowZero();`: the exception reports the line that called the named constructor, and a helper that built it elsewhere would hide which failure it is.

What one of them carries:

```php
$driverError = new \RuntimeException('Connection refused.');
$e = LedgerUnavailableException::unreachable($driverError);

assert($e->getMessage() === '[IV_7250] The ledger store is unreachable.');
assert($e->getCode() === 7250);
assert($e->errorCode === InvoiceCode::LedgerUnreachable);
assert($e->getPrevious() === $driverError);
```

### Catch by family at the edge

The edge maps families, not components:

| Base | SPL parent | Contract family | HTTP |
|---|---|---|---|
| `ValidationException` | `\DomainException` | `Validation` | 422 |
| `NotFoundException` | `\OutOfBoundsException` | `NotFound` | 404 |
| `ConfigurationException` | `\InvalidArgumentException` | `Configuration` | 500 |
| `ProtocolException` | `\UnexpectedValueException` | `Protocol` | 400 |
| `ContainerException` | `\LogicException` | `ContainerFailure` | 500 |
| `RuntimeException` | `\RuntimeException` | `Runtime` | 503 (retryable) or 500 |
| `UnauthenticatedException` | `\RuntimeException` | `Unauthenticated` | 401 |
| `PermissionDeniedException` | `\RuntimeException` | `PermissionDenied` | 403 |
| `ConflictException` | `\RuntimeException` | `Conflict` (under `Runtime`) | 409 |
| `ResourceExhaustedException` | `\RuntimeException` | `ResourceExhausted` (under `Runtime`) | 429 |
| `DeadlineExceededException` | `\RuntimeException` | `DeadlineExceeded` (under `Runtime`) | 504 |

```php
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Validation;

/** @return array{status: int, detail: string} */
function respond(callable $handle): array
{
    try {
        return $handle();
    } catch (Validation) {
        return ['status' => 422, 'detail' => 'The request is invalid.'];
    } catch (NotFound) {
        return ['status' => 404, 'detail' => 'The resource does not exist.'];
    } catch (Runtime) {
        return ['status' => 503, 'detail' => 'Try again later.'];
    }
}

$response = respond(static fn (): array => throw InvoiceNotFoundException::forNumber());

assert($response['status'] === 404);
```

The message goes to the logs with a correlation ID; users get a generic text (Spec V4.12.0 §23.6).

### One failure for every protocol

`Failure::of()` gives an edge everything it encodes, whatever its protocol ([ADR-005](docs/adr/ADR-005-failure-classification.md), [Specification ADR-001](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md)): the `Category`, the text a caller may read, the component's code, the field errors and the delay before a retry. An HTTP edge turns it into problem details, a gRPC edge into a status, a console into an exit code.

```php
use KaririCode\Exception\Category;
use KaririCode\Exception\Failure;

$missing = Failure::of(InvoiceNotFoundException::forNumber());

assert($missing->category === Category::NotFound);
assert($missing->message === 'No invoice has that number.');
assert($missing->code === 'IV_7210');

$down = Failure::of(LedgerUnavailableException::unreachable(new \RuntimeException('Connection refused.')));

assert($down->category === Category::Runtime);
assert($down->message === 'The service is temporarily unavailable; try again later.');
assert($down->code === null);
```

- A fault of the server (`Runtime`, `DeadlineExceeded`, `Configuration`, `ContainerFailure`, or a Throwable without a family) never shows its message or its code; the cause stays in `$failure->cause` for the logs.
- An exception that implements `Contract\Exception\ClientSafe` shows its `clientMessage()` instead of the generic text, except for `Runtime` itself, `Configuration`, `ContainerFailure` and a Throwable without a family.
- `Failure::invalid($validationResult)` lists every field error; `Failure::rateLimited($decision)` keeps the delay of a denied decision.
- A Throwable with two families fails closed, and an exception of a PSR-11 container is `ContainerFailure` even when it is also `NotFound`.

### Check the table in your conformance suite

Building the table is the check: it throws EX_1500–EX_1504 at the first rule broken.

```php
use KaririCode\Exception\ErrorCodeTable;

$table = new ErrorCodeTable(InvoiceCode::class);

assert($table->prefix === 'IV');
assert($table->block->contains(7250));
```

In a PHPUnit conformance test, the same construction goes inside a test method. `ErrorCodeTable` checks that the enum is int-backed, that the prefix is a capital letter followed by one to three capital letters or digits, and that every case lies inside `block()`. Whether your block is free is the registry's job: `CODE-BLOCKS.md` ships in the package, in a stable table format, if your tests want to read it.

## Safe messages

Every family base builds the message through `CarriesErrorCode`:

- `[PREFIX_code] text`: greppable across components.
- C0 and C1 controls, DEL, U+2028/U+2029 and the bidirectional controls become escapes (`\n`, `\u202e`): a newline smuggled into a message cannot start a forged log line (CWE-117), and an override cannot reverse what an operator reads.
- Invalid UTF-8 becomes U+FFFD, so JSON log encoders never fail on a message.
- `self::quote($name)` renders an identifier as a JSON literal capped at 128 characters, for the names that help an operator (a store, a route, a circuit):

```php
use KaririCode\Exception\NotFoundException;

final class StoreNotFoundException extends NotFoundException
{
    private function __construct(string $name)
    {
        parent::__construct(InvoiceCode::InvoiceMissing, sprintf('No store is registered as %s.', self::quote($name)));
    }

    public static function unknownStore(string $name): self
    {
        return new self($name);
    }
}

assert((new \ReflectionClass(StoreNotFoundException::class))->getConstructor()->isPrivate());

$e = StoreNotFoundException::unknownStore("ledger\n[ERROR] forged");

assert($e->getMessage() === '[IV_7210] No store is registered as "ledger\n[ERROR] forged".');
```

The line feed reaches the log as the two characters `\n`, so the forged `[ERROR]` line never starts. What no code can do for you: keep secrets, personal data and rejected values out of the text. That rule stays with the author (E-047).

## A component-wide catch type

Use a marker interface; an abstract component class would add a third level of inheritance (Spec §18):

```php
use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Exception\ValidationException;

interface InvoiceException extends ExceptionInterface {}

final class NegativeAmountException extends ValidationException implements InvoiceException
{
    private function __construct()
    {
        parent::__construct(InvoiceCode::AmountBelowZero, 'An invoice amount cannot be negative.');
    }

    public static function belowZero(): self
    {
        return new self();
    }
}

assert((new \ReflectionClass(NegativeAmountException::class))->getConstructor()->isPrivate());

assert(NegativeAmountException::belowZero() instanceof InvoiceException);
```

A component that must keep its own abstract root class (one extending an SPL exception) can use the trait there instead of a base. Declare the constructor and call the trait's under an alias, as the bases do, so Psalm sees `$errorCode` set:

```php
use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Exception\CarriesErrorCode;
use KaririCode\Exception\ErrorCode;

abstract class InvoiceFailure extends \RuntimeException implements ExceptionInterface
{
    use CarriesErrorCode {
        CarriesErrorCode::__construct as private carry;
    }

    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        $this->carry($errorCode, $message, $previous);
    }
}

final class LedgerTimeoutException extends InvoiceFailure
{
    private function __construct()
    {
        parent::__construct(InvoiceCode::LedgerUnreachable, 'The ledger store timed out.');
    }

    public static function timedOut(): self
    {
        return new self();
    }
}

assert((new \ReflectionClass(LedgerTimeoutException::class))->getConstructor()->isPrivate());

assert(LedgerTimeoutException::timedOut()->getMessage() === '[IV_7250] The ledger store timed out.');
```

## Limits

- It cannot keep secrets, personal data or rejected values out of a message: the text is the author's, and so is that rule (errata E-047, [SECURITY.md](SECURITY.md)).
- It does not check that a block is free. `ErrorCodeTable` checks one enum against its own `block()`; overlaps between components are found by the registry test over [`CODE-BLOCKS.md`](CODE-BLOCKS.md) ([ADR-002](docs/adr/ADR-002-code-block-registry.md)).
- It does not map categories to HTTP statuses, gRPC codes or exit codes, and writes no response: each protocol package encodes a `Failure`, as [Specification ADR-001](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md) sets.
- An exception carries a code, a message and a previous exception, and no context bag ([ADR-001](docs/adr/ADR-001-family-bases-over-the-contract.md)).
- Code enums are int-backed: `ErrorCodeTable` rejects a string-backed enum (EX_1503), and an exception built from one reports code 0 ([SPEC-001](docs/spec/SPEC-001-exception.md) §2.1).
- Messages are not translated. They are written for operators; what a user reads comes from the edge.
- It does not depend on `psr/container`: a container that implements PSR-11 adds `Psr\Container\ContainerExceptionInterface` to its own subclass of `ContainerException`, and `Category::of()` finds that interface by name.

## Errors

All seven exceptions extend `ConfigurationException`: a broken code table, or an edge that builds a failure from an outcome that is not one, is a set-up error found by tests.

| Code | Exception | Thrown when |
|---|---|---|
| EX_1500 | `InvalidCodeBlockException` | a `CodeBlock` gets reversed bounds or bounds outside 1000–9999 |
| EX_1501 | `NotAnErrorCodeException` | the class given to `ErrorCodeTable` is not an `ErrorCode` enum |
| EX_1502 | `InvalidErrorCodePrefixException` | the prefix does not have the registry's shape |
| EX_1503 | `ErrorCodeNotIntBackedException` | the enum is not int-backed |
| EX_1504 | `ErrorCodeOutsideBlockException` | a case lies outside the enum's own block |
| EX_1505 | `ValidResultIsNoFailureException` | `Failure::invalid()` gets a result that is valid |
| EX_1506 | `AllowedDecisionIsNoFailureException` | `Failure::rateLimited()` gets a decision that allows the call |

Build these seven exceptions through their named constructors: each has one fixed code and a private constructor in 3.0.0, implementing the transition approved in [ADR-006](docs/adr/ADR-006-the-shape-of-a-failure-class.md).

## Conformance

This revision declares KaririCode Specification 4.12.0, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4120-COMPLIANCE](docs/quality/QD-V4120-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.12.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 ([requirement map](SECURITY.md#asvs-50)) |
| Error codes | EX 1500–1599 |

## Compatibility

Every public type is `@api`: within a major release line, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (Spec 4.5.0 §32.3). The error codes EX_1500–EX_1506 are part of that promise. Message texts and the rows of `CODE-BLOCKS.md` are not. [ADR-004](docs/adr/ADR-004-compatibility-promise.md) records the promise and what it leaves out. Version 3.0.0 implements the deprecation announced in 2.2.0: the concrete exception constructors are private and the two multi-code exception types are replaced by one type per code. Family bases, code enum values and their constructor signatures remain unchanged, including the optional retry-after argument on ResourceExhaustedException.

## Upgrading

The 2.x line is no longer maintained; existing tags remain available for reproducibility. For the 2.x to 3.0 migration and exact catch/factory mapping, see [UPGRADE.md](UPGRADE.md#upgrading-from-2x-to-30). 2.0.0 replaces the whole 1.x API (25 domain classes, `AbstractException`, `getContext()`); see [UPGRADE.md](UPGRADE.md). 1.x stays installable with `^1.2`.

3.1.0 also accepts kariricode/contract 3.0, so Composer may install that version in a project that does not ask for one. If your own code uses the interfaces of kariricode/contract, require the major version you need in your `composer.json`; [Upgrade to Contract 3.0](https://github.com/KaririCode-PHP/contract/blob/v2.18.0/README.md#upgrade-to-contract-30) has the steps.

## Development

The package keeps no QA tool in `require-dev`. [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools pinned in `devkit.php` into `.kcode/` (git-ignored) and runs this repository's own configs (`'root_configs' => true`).

`kcode` is the release that [`.github/workflows/ci.yml`](.github/workflows/ci.yml) pins by version and SHA-256 (`KCODE_VERSION` and `KCODE_SHA256`). Download `kcode.phar` from that [release](https://github.com/KaririCode-PHP/devkit/releases), check its SHA-256 against the pinned one and put it on your `PATH` as `kcode`, once. [`tools/ci/install-admitted-devkit.sh`](tools/ci/install-admitted-devkit.sh), which CI runs, also verifies the signed tag and the build attestation.

From the repository root:

```bash
composer install            # kariricode/contract only
kcode init                  # install the pinned toolchain into .kcode/
composer check              # style, PHPStan max, Psalm 1, complexity, both suites, mutation
kcode spec:check            # the configuration the KaririCode Specification asks for
kcode docs:examples:run     # every PHP example of the READMEs, docs/ and the docblocks
composer security           # audit of the runtime and the toolchain, secret scan
composer sbom               # CycloneDX 1.5 SBOM
```

The examples run after [`tests/Documentation/prelude.php`](tests/Documentation/prelude.php), which loads the README's invoicing classes for the examples that use them.

## Documentation

[docs/README.md](docs/README.md) indexes the specification, the six ADRs and the quality records. [CODE-BLOCKS.md](CODE-BLOCKS.md) is the ecosystem's registry of error-code blocks.

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/exception/issues); pull
requests must pass `composer check`, `kcode spec:check` and
`kcode docs:examples:run`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
