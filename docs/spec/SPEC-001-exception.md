# SPEC-001: kariricode/exception 3.0

- **Version:** 3.0.0 (candidate)
- **Date:** 2026-11-27 (2.0.0); 2026-12-12 (2.1.0); 2026-12-27 (3.0.0 candidate)
- **Conformance declaration:** KaririCode Specification 4.8.1, ARFA 1.3 level 1, OWASP ASVS 5.0 level 1. Reviewed against signed Specification 4.10.3; admission of 3.0.0 remains pending.
- **Decisions:** ADR-001 (family bases), ADR-002 (code-block registry), ADR-003 (toolchain), ADR-005 (failure classification), ADR-006 (one class per code)

## 1. Purpose and position

Optional base classes for the exception families of kariricode/contract
(Spec V4.3.3 §8.4), and, since 2.1.0, the one classification of failures
that every protocol edge encodes (KaririCode Specification ADR-001). A component that uses them gets the
SPL parent of each family, a `[PREFIX_code]` message tag, text that is safe
to log, and a check of its code table. The package depends on PHP `^8.4`
and kariricode/contract `^2.14.1`, nothing else, so it can never be part of a
dependency cycle (§31).

```text
 kariricode/contract   Exception\ExceptionInterface + 8 families, 3 subfamilies of Runtime, ClientSafe
          ▲
          │ implements, reads
 kariricode/exception  11 abstract bases · ErrorCode · CodeBlock · ErrorCodeTable · Category · Failure
          ▲
          │ extends (optional)
 component             InvoiceCode enum + one final class per failure
```

## 2. Public API

Twenty-five types, all in `KaririCode\Exception`.

| Type | Kind | Role |
|---|---|---|
| `ErrorCode` | interface, extends `\BackedEnum` | a component's code table: `prefix(): string`, `block(): CodeBlock` |
| `CodeBlock` | final readonly class | `first`, `last`; `contains(int)`, `overlaps(CodeBlock)`; `FLOOR` 1000, `CEILING` 9999 |
| `ErrorCodeTable` | final readonly class | a verified `ErrorCode` enum: `enum`, `prefix`, `block` |
| `CarriesErrorCode` | trait | `$errorCode`, the constructor, `quote()`, message neutralisation |
| `ValidationException` | abstract class | `\DomainException` + `Validation` |
| `NotFoundException` | abstract class | `\OutOfBoundsException` + `NotFound` |
| `ConfigurationException` | abstract class | `\InvalidArgumentException` + `Configuration` |
| `ProtocolException` | abstract class | `\UnexpectedValueException` + `Protocol` |
| `ContainerException` | abstract class | `\LogicException` + `ContainerFailure` |
| `RuntimeException` | abstract class | `\RuntimeException` + `Runtime` |
| `UnauthenticatedException` | abstract class (2.1.0) | `\RuntimeException` + `Unauthenticated` |
| `PermissionDeniedException` | abstract class (2.1.0) | `\RuntimeException` + `PermissionDenied` |
| `ConflictException` | abstract class (2.1.0) | `\RuntimeException` + `Conflict` (a `Runtime`) |
| `ResourceExhaustedException` | abstract class (2.1.0) | `\RuntimeException` + `ResourceExhausted` (a `Runtime`); `$retryAfterSeconds`, at least 1 or null |
| `DeadlineExceededException` | abstract class (2.1.0) | `\RuntimeException` + `DeadlineExceeded` (a `Runtime`) |
| `Category` | string-backed enum (2.1.0) | one case per family and `Internal`; `of(Throwable)`, `isClientFault()` |
| `Failure` | final readonly class (2.1.0) | `category`, `message`, `code`, `violations`, `retryAfterSeconds`, `cause`; `of()`, `invalid()`, `rateLimited()` |
| `ExceptionCode` | enum | this package's codes, EX 1500–1599 |
| `InvalidCodeBlockException` | final class | EX_1500 |
| `NotAnErrorCodeException` | final class (3.0.0) | EX_1501 |
| `InvalidErrorCodePrefixException` | final class (3.0.0) | EX_1502 |
| `ErrorCodeNotIntBackedException` | final class (3.0.0) | EX_1503 |
| `ErrorCodeOutsideBlockException` | final class (3.0.0) | EX_1504 |
| `ValidResultIsNoFailureException` | final class (3.0.0) | EX_1505 |
| `AllowedDecisionIsNoFailureException` | final class (3.0.0) | EX_1506 |

Concrete exceptions declare a private constructor fixing one code. The abstract family base constructors are extension points and remain unchanged.

### 2.1 Constructor of every family base

```php
// illustrative: the constructor signature, not a program
public function __construct(ErrorCode $errorCode, string $message, ?Throwable $previous = null)
// ResourceExhaustedException only:
public function __construct(ErrorCode $errorCode, string $message, ?int $retryAfterSeconds = null, ?Throwable $previous = null)
```

- `getCode()` returns `$errorCode->value` when the enum is int-backed, and
  0 otherwise (`ErrorCodeTable` rejects string-backed tables).
- `$errorCode` is `public private(set)`: readable by anyone, written only
  by the base class, once, in this constructor.
- `getPrevious()` returns `$previous`.
- `getFile()` and `getLine()` name the line that called the named
  constructor when the exception is built inside a static method of its own
  hierarchy; otherwise they name the line of `new`, as PHP does. The trace
  is the one PHP took: frame #0 is the named constructor.

### 2.2 Message

`getMessage()` returns `[` + `prefix()` + `_` + value + `] ` + text, after
neutralisation:

| Input | Output |
|---|---|
| U+0000–U+001F | the short JSON escape (`\n`, `\r`, `\t`, `\b`, `\f`) or `\u00XX` |
| U+007F–U+009F | `\u007f` … `\u009f` |
| U+061C, U+200E, U+200F, U+2028–U+202E, U+2066–U+2069 | `\uXXXX` |
| invalid UTF-8 | U+FFFD per invalid sequence |
| everything else | unchanged (backslashes, quotes, letters, emoji) |

The tag goes through the same filter, so a malformed `prefix()` cannot
break a log line either.

### 2.3 `quote(string $identifier): string`

Protected static, for named constructors. Returns a JSON string literal
(`JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE`) of the identifier with
invalid UTF-8 replaced, cut after 128 characters with `…`. For identifiers
only: never a secret or personal data (E-047).

### 2.4 `ErrorCodeTable`

`new ErrorCodeTable(string $enum)` checks, in order, and throws at the first
failure:

| Rule | Exception | Code |
|---|---|---|
| `$enum` names an enum implementing `ErrorCode` | `NotAnErrorCodeException::notAnErrorCode()` | 1501 |
| `prefix()` matches `\A[A-Z][A-Z0-9]{1,3}\z` | `InvalidErrorCodePrefixException::invalidPrefix()` | 1502 |
| `block()` is a valid block | `InvalidCodeBlockException::invalidBounds()` | 1500 |
| every case value is an int | `ErrorCodeNotIntBackedException::notIntBacked()` | 1503 |
| every case value lies in `block()` | `ErrorCodeOutsideBlockException::codeOutsideBlock()` | 1504 |

An enum without cases is valid. Messages name the enum and the case, both
identifiers PHP has validated, and never the rejected prefix or value.

### 2.5 Classification (2.1.0, precedence corrected in 2.2.3)

| Member | Semantics |
|---|---|
| `Category::of()` | reads types only, in this order, so a Throwable with two families fails closed: a PSR-11 `ContainerExceptionInterface` (by name) or `ContainerFailure`, `Configuration`, `DeadlineExceeded`, `Conflict`, `ResourceExhausted`, `Runtime`, `Unauthenticated`, `PermissionDenied`, `NotFound`, `Protocol`, `Validation`; anything else is `Internal` |
| `Category::isClientFault()` | true for `Validation`, `Protocol`, `NotFound`, `Unauthenticated`, `PermissionDenied`, `Conflict`, `ResourceExhausted` |
| `Failure::$message` | a `ClientSafe` text, except for `Runtime`, `Configuration`, `ContainerFailure` and `Internal`; else the untagged message of `Validation`, `Protocol` and `NotFound` (the generic text when that is empty); else the generic text of the category |
| `Failure::$code` | the `PREFIX_code` the message starts with, for a client fault; null otherwise |
| `Failure::$retryAfterSeconds` | from `ResourceExhausted` or `Resilience\CallNotPermittedException`; from a denied `RateLimitDecision`, at least 1 |
| `Failure::invalid()`, `Failure::rateLimited()` | throw `ValidResultIsNoFailureException` (EX_1505) for a valid result or `AllowedDecisionIsNoFailureException` (EX_1506) for an allowed decision |

A component implements exactly one exception family. When an invalid Throwable implements contradictory Runtime subfamilies, DeadlineExceeded (a server fault) takes precedence over Conflict and ResourceExhausted (client faults). A specific Runtime subfamily still takes precedence over Runtime itself because each subfamily extends Runtime. Valid single-family classifications, the existing public text policy and the protocol mappings remain unchanged.

## 3. Invariants

1. A `CodeBlock` that exists satisfies `1000 <= first <= last <= 9999`.
2. `a->overlaps(b) === b->overlaps(a)`, and it is true exactly when some
   code lies in both blocks (property-tested over 200 generated pairs).
3. An `ErrorCodeTable` that exists describes a valid table.
4. Every exception in `src/` implements exactly one family and carries an
   `ErrorCode`.
5. No type in `src/` has static state, a writable public property, a magic
   method other than `__construct`, or a zero-argument getter.

## 4. Using it in a component

1. Claim a block in `CODE-BLOCKS.md` (ADR-002).
2. Declare the codes:

   ```php
   use KaririCode\Exception\CodeBlock;
   use KaririCode\Exception\ErrorCode;

   enum InvoiceCode: int implements ErrorCode
   {
       case AmountBelowZero = 7200;
       case LedgerUnreachable = 7250;

       public static function prefix(): string { return 'IV'; }

       public static function block(): CodeBlock { return new CodeBlock(7200, 7299); }
   }
   ```

3. One final class per failure, extending the family base (Specification
   4.8.0 §8.4). The constructor is private and fixes the code; each public
   static named constructor states one rule in a fixed text and takes no
   part of it from its caller; what a handler needs is a typed `readonly`
   property:

   ```php
   use KaririCode\Exception\RuntimeException;

   final class LedgerUnavailableException extends RuntimeException
   {
       private function __construct(string $rule, public readonly int $attempts, \Throwable $previous)
       {
           parent::__construct(errorCode: InvoiceCode::LedgerUnreachable, message: $rule, previous: $previous);
       }

       public static function unreachable(int $attempts, \Throwable $previous): self
       {
           return new self('The ledger store is unreachable.', $attempts, $previous);
       }
   }
   ```

   Build it where it is thrown (`throw LedgerUnavailableException::unreachable(3, $e);`):
   the exception reports the line that called the named constructor (§2.1),
   and a helper that built it elsewhere would report its own line for every
   failure. A class that inherited the base's public constructor in an
   earlier release declares it with `@deprecated <version> Private in <next
   major>` in its next minor release and makes it private in the next major
   (§32.3), as this package does in 2.2.0 (ADR-006).
4. For a component-wide catch type, add a marker interface that extends
   `Contract\Exception\ExceptionInterface` and implement it on each class;
   an abstract component class would add a third level (§18).
5. In the conformance suite: `new ErrorCodeTable(InvoiceCode::class);`.

## 5. Compatibility

2.0.0 removes the whole 1.x API; `UPGRADE.md` maps it. From 2.0.0 on, the
public API of §2, the message format of §2.2 and the codes of
`ExceptionCode` follow SemVer. The neutralised character set may grow in a
minor release (new characters get escaped); it never shrinks outside a
major.

## 6. Verification

`tests/Unit` covers every type (304 tests, MSI 100% under Infection);
`tests/Conformance` enforces §29.2 over `src/` and checks the registry;
`docs/quality/QD-V433-COMPLIANCE.md` records the gate results.
