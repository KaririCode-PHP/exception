# Upgrade guide

## Upgrading from 2.x to 3.0

The 2.x line is no longer maintained as of 2026-12-28. Existing releases
remain available; migrate consumers to the current 3.x release.

3.0 implements the concrete-exception shape already approved in
[ADR-006](docs/adr/ADR-006-the-shape-of-a-failure-class.md). All seven codes
retain their numeric values, meaning, messages, and Configuration family.
The abstract family bases, their constructor signatures, the ErrorCode
interface, ErrorCodeTable/CodeBlock API, and Failure/Category API remain
available. No new runtime dependency is added.

1. Update the Composer constraint to `^3.0`.
2. Replace direct construction of the deprecated concrete exceptions with
   the matching named constructor below, and replace old catch classes
   with the exact new types or the correct Configuration contract family.
3. Keep catching by family at a protocol edge. Do not infer the category
   by a message string or class-name suffix.
4. Run each consuming component's dependency, conformance and fail-closed
   gates against the new release.

| Code | 2.x concrete exception | 3.0 named constructor |
|---|---|---|
| EX_1500 | `InvalidCodeBlockException` | `InvalidCodeBlockException::invalidBounds()` |
| EX_1501 | `InvalidErrorCodeTableException` | `NotAnErrorCodeException::notAnErrorCode()` |
| EX_1502 | `InvalidErrorCodeTableException` | `InvalidErrorCodePrefixException::invalidPrefix(string $enum)` |
| EX_1503 | `InvalidErrorCodeTableException` | `ErrorCodeNotIntBackedException::notIntBacked(string $enum)` |
| EX_1504 | `InvalidErrorCodeTableException` | `ErrorCodeOutsideBlockException::codeOutsideBlock(string $enum, string $case)` |
| EX_1505 | `InvalidFailureException` | `ValidResultIsNoFailureException::fromValidResult()` |
| EX_1506 | `InvalidFailureException` | `AllowedDecisionIsNoFailureException::fromAllowedDecision()` |

The enum argument is the enum class name (for example, InvoiceCode::class);
the case argument is the name of the rejected enum case. The old multi-code
classes are removed, not aliased. A catch that previously
used InvalidErrorCodeTableException for all four errors may list the four
new classes in a union catch; a general configuration boundary should catch
the Configuration contract. The corresponding rule for InvalidFailureException
is a union of the two new result/decision exception classes.

## Upgrading from 1.x to 2.0

2.0 is a different design, so there is no drop-in path. 1.x shipped final
exceptions per domain; 2.0 ships abstract bases per `kariricode/contract`
family, and each component writes its own exceptions with its own codes.
Nothing forces the move: `"kariricode/exception": "^1.2"` keeps working.

## Steps

1. Require `kariricode/exception` `^3.0` and `kariricode/contract`
   `^2.14.1 || ^3.0` (PHP 8.4). The 2.x line of this package is no longer
   maintained, and these steps lead to 3.0 as well: it has the same family
   bases.
2. Claim a block for your component in [CODE-BLOCKS.md](CODE-BLOCKS.md) and
   declare an int-backed enum implementing `ErrorCode`.
3. For each 1.x class you threw, write one final class in your component
   that extends the family base below, with named constructors whose text
   states the rule and never the rejected value.
4. Replace `getContext()` reads with typed properties on your class, filled
   in the named constructor; or drop them, if they only carried what the
   message or `previous` already says.
5. Replace `getErrorCode()` (the 1.x string such as `DB_QUERY_ERROR`) with
   `$exception->errorCode`, the enum case.
6. Catch by contract family at the edge, not by class.
7. Add `new ErrorCodeTable(YourCode::class)` to your conformance suite.

## Class map

| 1.x | 2.0 base to extend | Notes |
|---|---|---|
| `Validation\ValidationException`, `Validation\RuleViolationException`, `Input\InputException` | `ValidationException` | a component that collects several errors returns a result object (Spec §8.1) |
| `Config\ConfigurationException` | `ConfigurationException` | |
| `Container\ContainerException` | `ContainerException`, or `NotFoundException` for an unbound identifier | |
| `Routing\RoutingException` | `NotFoundException` (no route), `ProtocolException` (malformed request) | |
| `Network\HttpException`, `Network\NetworkException`, `ExternalService\ExternalServiceException` | `RuntimeException` (peer down or slow), `ProtocolException` (malformed response) | the HTTP status of a peer is data for the message or a typed property |
| `Database\DatabaseException`, `Cache\CacheException`, `Queue\QueueException`, `File\FileException`, `Session\SessionException` | `RuntimeException` | chain the driver's exception as `previous` |
| `Auth\AuthenticationException`, `Auth\AuthorizationException`, `Security\SecurityException` | none by default | authentication and authorization outcomes are result objects that fail closed (Spec §8.2, §8.3); throw only for faults, as `RuntimeException` or `ConfigurationException` |
| `Security\EncryptionException` | `RuntimeException` or `ConfigurationException` (missing key) | |
| `Template\TemplateException`, `Localization\LocalizationException`, `Middleware\MiddlewareException`, `Event\EventException`, `System\SystemException`, `Runtime\RuntimeException` | the family the failure belongs to | |
| `AbstractException`, `ExceptionMessage`, `Contract\ErrorMessage`, `Contract\Throwable` | removed | `CarriesErrorCode` and `ErrorCode` replace them |

## Codes

1.x codes (1001–3102) overlap the blocks of async-primitives and eventloop
and are not carried over. Your component's codes come from its own block.
