# ADR-004: Every public type is @api, and what the version number promises

- **Status:** Accepted
- **Date:** 2026-12-11
- **Component:** kariricode/exception 2.0.5
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

## Context

KaririCode Specification 4.5.0 §32.3 says that Semantic Versioning promises
nothing until a component says what its public API is, and that the
docblock of each public type says it with one tier: `@api`, `@experimental`
or `@internal`. A type with no tier is a candidate, published but never
promised, and the portal labels it so.

Until 2.0.4 no type of this package carried a tier. Yet the package is
small, and every one of its 13 types is there to be used by other
components:

- the six family bases and the `CarriesErrorCode` trait are what a
  component extends or uses;
- `ErrorCode`, `CodeBlock` and `ErrorCodeTable` are what a component's code
  enum and its conformance test are written against;
- `ExceptionCode`, `InvalidCodeBlockException` and
  `InvalidErrorCodeTableException` are what such a test catches when a
  table is broken.

There is no plumbing to hide: no type is called only from inside the
package.

## Decision

1. All 13 types are `@api`. Within 2.x, a release does not remove or rename
   a type, a public method, a public property, a constant or an enum case;
   does not rename, reorder, retype or make required a parameter, nor
   narrow what it accepts; does not widen a return type, add an exception
   a method does not document, or add a method to an interface
   (`ErrorCode`).
2. The error codes EX_1500–EX_1504 and the prefix `EX` are part of the
   promise: a component's conformance test may assert them.
3. Not covered: the text of messages, including the escapes that
   `CarriesErrorCode` writes, so that a future release can escape a
   character it does not escape today; the rows of `CODE-BLOCKS.md`, which
   change whenever a component claims or releases a block; performance.
4. A deprecation follows §32.3: `@deprecated <version> <replacement>` in
   the docblock, a *Deprecated* entry in the CHANGELOG, and removal no
   earlier than the next major release, with at least one minor release in
   between.
5. `SpecConformanceTest` checks that every type carries exactly one tier,
   and that the docblock of every `@api` type shows a fenced `php` example,
   which `kcode docs:examples:run` runs (§17.3).

## Consequences

- The README's *Compatibility* section states this promise and links here.
- A new type has to choose its tier before it is merged; the conformance
  test fails otherwise.
- `@experimental` and `@internal` are not used today. A type that needs
  room to change later enters as `@experimental` rather than `@api`.
- The model is kariricode/parser ADR-019, which tiers 320 types; this
  package needs only the first of its three tiers.
