# ADR-005: One classification of failures for every protocol edge

- **Status:** Accepted
- **Date:** 2026-12-12
- **Component:** kariricode/exception 2.1.0
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

## Context

KaririCode Specification ADR-001 (protocol-agnostic error model) decides
that a failure is classified once and that each protocol encodes the
classification in its own `encodeErrors`: HTTP, gRPC, GraphQL, WebSocket,
SSE, the console and the queue. kariricode/contract 2.14.0 (its ADR-011)
adds the vocabulary: the families `Unauthenticated` and `PermissionDenied`,
the subfamilies of `Runtime` `Conflict`, `ResourceExhausted` and
`DeadlineExceeded`, and `ClientSafe` for the text a caller may read.

Every protocol package already requires this package (http, grpc,
graphql, websocket, sse, queue, runtime, router, service-client), and none
of them classifies alike today: the same `NotFound` answers HTTP 500 (the
runtime's catch), gRPC `INTERNAL` and an opaque GraphQL error. ADR-001 of
this package already states the HTTP answer of each base; the
classification belongs next to the bases.

One hazard is specific to the ecosystem. The dependency-injection
container's `NotFoundException` is `NotFound` for the contract and
`NotFoundExceptionInterface` for PSR-11, because PSR-11 asks for it. If it
reaches an edge, a classification by family alone answers 404 and shows its
message: a defect of the server presented as a missing resource, with a
service identifier in the text.

## Decision

1. **Five more family bases**, as ADR-001 item 1 defines them:
   `UnauthenticatedException`, `PermissionDeniedException`,
   `ConflictException`, `ResourceExhaustedException`,
   `DeadlineExceededException`. Each extends SPL's `\RuntimeException`, the
   parent the contract's docblock names, and implements its family alone.
   `ResourceExhaustedException` takes the delay as a third constructor
   argument and keeps it in `$retryAfterSeconds`; a delay below 1 becomes
   1, null stays unknown.

2. **`Category`**, a string-backed enum with one case per family and
   `Internal` for a Throwable that has none. Its values are the names a log
   line or a GraphQL `extensions.code` carries (`NOT_FOUND`,
   `RESOURCE_EXHAUSTED`). `Category::of()` reads types only:
   - the faults of the server come first, so a Throwable with two families
     fails closed: `ContainerFailure`, `Configuration`, `DeadlineExceeded`,
     `Conflict`, `ResourceExhausted`, `Runtime`, then `Unauthenticated`,
     `PermissionDenied`. `DeadlineExceeded` precedes the client-fault
     Runtime subfamilies for contradictory implementations; those
     subfamilies still precede the Runtime parent they extend. Precedence
     among the remaining client families is unchanged: `NotFound`,
     `Protocol`, `Validation`. `PermissionDenied` before
     `NotFound` follows AIP-193: permission is checked before existence;
   - a Throwable that implements PSR-11's `ContainerExceptionInterface` is
     `ContainerFailure`, found by the interface's name, so the package does
     not depend on psr/container (Spec 4.6.1 §8.4: PSR exceptions are
     converted at the edge; one that was not is a defect).

   `isClientFault()` tells the cases a caller can act on (the first seven)
   from the faults of the server or a dependency.

3. **`Failure`**, a final readonly value with what every edge needs: the
   category, the text for the caller, the component's code
   (`IV_7210`), the field errors (`list<Result\ValidationError>`), the
   delay before trying again, and the cause for logs. It has three named
   constructors: `of(Throwable)`, `invalid(ValidationResult)` and
   `rateLimited(RateLimitDecision)`. The last two throw
   `InvalidFailureException` (EX_1505, EX_1506) for an outcome that is not
   a failure. In the 3.0.0 candidate, ADR-006 replaces this multi-code
   class with `ValidResultIsNoFailureException` and
   `AllowedDecisionIsNoFailureException`, preserving the codes and family.

4. **The text follows decision 3 of Specification ADR-001.**
   - A `ClientSafe` text, except for `Runtime` itself, `Configuration`,
     `ContainerFailure` and `Internal`.
   - Otherwise the message of a `Validation`, `Protocol` or `NotFound`
     exception without its `[PREFIX_code]` tag: the registry and E-047 make
     those messages safe for a caller.
   - Otherwise a fixed generic text per category. A fault of the server
     never shows its message (CWE-209).

   The code is kept only for the faults a caller can act on; it is read
   from the tag every message starts with (registry rule 2), so a
   component that writes the tag by hand is read like one that uses
   `CarriesErrorCode`.

5. **The answers per protocol stay in the protocol packages.** `Failure`
   carries no status, code or exit code: Specification ADR-001 sets them,
   and each protocol package encodes them and tests its column (ARFA 1.3
   §7.2). The delay comes from `ResourceExhausted` or from
   `Resilience\CallNotPermittedException`.

6. **psr/container in `require-dev`**, for the test of the PSR-11 rule
   only. The runtime requirement stays PHP and kariricode/contract
   (`^2.14.1`).

## Alternatives Considered

| Alternative | Why not |
|---|---|
| The classification in kariricode/error-handling | every protocol package would depend on a package that installs global handlers it does not need; this package is already required by all of them |
| Projections per protocol on `Category` (`httpStatus()`, `grpcCode()`) | the core would know every protocol and change for each new one; Specification ADR-001 gives the encoding to the adapter |
| Cases named after gRPC codes | `Validation` and `Protocol` share `INVALID_ARGUMENT`, and three faults share `INTERNAL`; one case per family keeps what the producer knew |
| Show every message of a client fault | the authenticator's messages hold internal detail by design; `ClientSafe` exists for that text |
| Classify a PSR-11 `NotFound` as `NotFound` | it answers 404 with a service identifier in the text |
| A public constructor on `Failure` | an edge could build a failure that contradicts its category; three named constructors cover the outcomes the ecosystem has |

## Consequences

### Positive

- Every protocol edge reads one `Failure` and encodes it; the same
  exception gets the same meaning on HTTP, gRPC, GraphQL, the console and
  the queue.
- A fault of the server never leaks its message or its code, whatever edge
  encodes it.
- Retry decisions read `Category` instead of lists of classes.

### Negative

- The package grows from "base classes and codes" to "base classes, codes
  and classification"; ADR-001's scope widens accordingly.
- The generic texts are English and part of the API: changing one changes
  what callers read. Localisation, when it comes, keys on the category.
- 2.1.0 requires kariricode/contract `^2.14.1`: the first release whose
  tag Packagist serves with the new families (2.14.0 kept the commit of
  2.13.0).

## ARFA 1.3

- **P1:** `Failure` is immutable; the bases hold no mutable state.
- **P2:** not affected; classification is synchronous (level 1).
- **P3:** the delay lets a caller choose when to retry.
- **P4:** no transport value anywhere; each protocol encodes the category.
- **P5:** the cause and the code are kept for logs and traces.

## References

- KaririCode Specification ADR-001 (protocol-agnostic error model);
  KaririCode Specification 4.6.1 §8.1, §8.4 and §23.6.
- kariricode/contract 2.14.0, ADR-011; ADR-001 and ADR-002 of this
  package.
- Google, AIP-193 *Errors* (ErrorInfo, BadRequest, RetryInfo; permission
  before existence); gRPC, *Status codes and their use in gRPC*.
- PHP-FIG PSR-11 §1.3 (exceptions).
- MITRE CWE-209; OWASP Top 10 2025, A10.
- kariricode/dependency-injection `Exception\NotFoundException`, read on
  2026-12-12.
