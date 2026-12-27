# ADR-006: The shape of a failure class, from Specification 4.8.0

- **Status:** Accepted
- **Date:** 2026-12-17
- **Component:** kariricode/exception 2.2.0
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

## Context

Specification 4.7.0 (E-073, E-074) states the shape of an exception class in
§8.4, and 4.8.0 checks it in §29.2: each failure is a `final` class on the
base of its family; its constructor is private and fixes one code; each
public static named constructor states one rule in a fixed text, and none
takes the text from its caller; what a handler needs is a typed `readonly`
property; and the exception is built where it is thrown, never by a helper
outside its hierarchy. The specification cites this package as the source of
the rule (proof checklist E27).

The package does not follow all of it:

- Since 2.0.0, SPEC-001 §4 and the README taught a class that inherits the
  public constructor of its base and passes a code from each named
  constructor. The three exceptions of this package are built that way, and
  so are the components that copied the example.
- `InvalidErrorCodeTableException` carries four codes (EX_1501 to EX_1504)
  and `InvalidFailureException` two (EX_1505, EX_1506): one class per rule
  of `ErrorCodeTable` and of `Failure`, not one per code.

Within 2.x the promise of ADR-004 covers the public constructor of every
`@api` class and the type each method throws (Specification §32.3).

## Decision

1. **The family bases keep their public constructors in 2.x.** Every
   component's named constructors and private constructors call them.
2. **2.2.0 deprecates the public constructors of the three exceptions of
   this package.** Each class declares the constructor it inherited, with
   `@deprecated 2.2.0 Private in 3.0.0`; 3.0.0 makes it private and lets it
   fix one code.
3. **3.0.0 gives each code its own class.** `InvalidErrorCodeTableException`
   becomes four classes and `InvalidFailureException` two, each throwing the
   code it throws today; EX_1500 to EX_1506 keep their values and meanings,
   which ADR-004 promises. Until then the conformance test lists the two
   classes with their codes, so a third class with several codes, or a
   change to the listed ones, fails.
4. **SPEC-001 §4 and the README teach the shape of §8.4:** a private
   constructor that fixes the code, a fixed text per named constructor, typed
   data for a handler, the exception built at the throw site. A component
   whose classes inherited the public constructor follows step 2 in its next
   minor release and makes the constructor private in its next major.
5. **The conformance suite checks §8.4 and §29.2 of 4.8.0:** a private
   constructor or one deprecated for 3.0.0; one code per class, the listed
   two aside; no named constructor that takes its text; no method outside an
   exception that returns one; no name that contradicts its declaration
   (E-089); and, in `TestNamesTest`, the test names of §19.8.

## Implementation record (3.0.0 candidate)

The candidate completes decisions 2 and 3: the three deprecated public
constructors are no longer accessible and the two multi-code types are
replaced by six concrete types. The one-code-per-class rule is checked
without the two historical conformance exemptions. The abstract family
constructors remain unchanged; changing them was not part of this
approved transition. See [the migration map](../../UPGRADE.md).

## Alternatives Considered

- **Private constructors and the split in 2.2.0.** Rejected: a caller of
  `new InvalidCodeBlockException(...)` and a `catch` of
  `InvalidErrorCodeTableException` would break inside 2.x.
- **Protected constructors on the family bases.** Rejected for 2.x: every
  component's `new self(...)` would keep working, but any code that builds a
  component's exception with `new` would break. 3.0.0 may weigh it against a
  private constructor in each class.
- **Wait for 3.0.0 without a deprecation.** Rejected: §32.3 deprecates an
  `@api` element in a minor release before a major release removes it.

## Consequences

### Positive

- The guidance components copy matches §8.4, so new classes start in the
  shape the conformance checks expect.
- Static analysis reports every direct `new` of the three exceptions before
  3.0.0 removes it.

### Negative

- Two classes keep several codes until 3.0.0, listed in the conformance
  test.
- The deprecated constructors are boilerplate that 3.0.0 replaces.

## ARFA 1.3

- **P4 Protocol Agnosticism:** a class per failure and a code per class keep
  the answer of every edge a function of the type, not of the text.

## References

- KaririCode Specification 4.8.0, §8.4, §18, §29.2, §32.3; errata E-047,
  E-073, E-074; proof checklist E27.
- ADR-001 (family bases), ADR-004 (compatibility promise) of this package.
