# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [3.1.0] — 2026-12-30

### Added

- The package accepts kariricode/contract 3.0 next to 2.x: the constraint is
  `^2.14.1 || ^3.0`. Contract 3.0 changes no type that this package uses, so
  `src/` is the one of 3.0.1.

  **Upgrade note:** nothing to do for this package. Composer may now install
  Contract 3.0, which removes 25 types and renames four queries. If your own
  code uses the interfaces of kariricode/contract, require the major version you
  need in your `composer.json`, for example `"kariricode/contract": "^2.18"`.
  The steps to move are in
  [Upgrade to Contract 3.0](https://github.com/KaririCode-PHP/contract/blob/v2.18.0/README.md#upgrade-to-contract-30).

### Changed

- The package declares KaririCode Specification 4.12.0 (`extra.kariricode.spec`),
  and its quality record is
  [QD-V4120-COMPLIANCE](docs/quality/QD-V4120-COMPLIANCE.md).

### Documentation

- End maintenance of the 2.x line and direct consumers to the supported
  3.x line. Existing releases and tags are retained.

## [3.0.1] — 2026-12-28

### Changed

- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- The README opens with what the package is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101).
- SECURITY.md lists 3.x as supported without a condition: 3.0.0 is released.
- The upgrade guide no longer says to wait for the 3.0.0 release.
- The docblock of `ErrorCode` says what `ErrorCodeTable` checks: the backing
  type, the block and the shape of the prefix. It does not check that the prefix
  is unique, as the text said before.

## [3.0.0] — 2026-12-27

### Breaking changes

- Complete ADR-006: make the seven concrete exceptions' constructors
  private, and split the two multi-code classes into one final class per
  existing error code. Error-code enum values, families, messages and
  abstract family constructor signatures are unchanged. See UPGRADE.md.

### Added

- Bind the existing rejection and redaction checks to a fail-closed
  security group; exercise every specified control character and a malformed
  prefix, and document the security boundary and supply-chain obligations.

- Reserve the four AI component code blocks in the registry: MCP 5600–5699,
  AIP 5700–5799, AIA 5800–5899 and AIK 5900–5999. These are claims,
  not evidence of released runtimes or allocated individual failures.
- Conformance checks preserve the exact four package, prefix and range
  assignments while permitting a verified release to change their status.

### Changed

- Adopt the signed, admitted DevKit 1.14.0 and its first-party E-099
  cognitive complexity checks without weakening the existing thresholds.
  Remove the abandoned cognitive complexity tool from the engineering lock.

- Review against signed Specification 4.10.3, with the admitted DevKit 1.14.0
  toolchain carrying the 4.10.1 rules. The previously verified Specification
  4.8.1 declaration and existing ARFA/ASVS levels are unchanged.

### Fixed

- Preserve server-fault precedence when an invalid Throwable implements
  contradictory Runtime subfamilies. DeadlineExceeded now takes precedence
  over Conflict and ResourceExhausted, while all valid single-family
  classifications and public API signatures remain unchanged.
- Document owner-approved, risk-based vulnerability remediation targets
  and maintain private handling, escalation and review of exceptions.

No runtime dependency constraint changes. The approved concrete exception
types and constructors are the only breaking public API changes. Developer
examples and the upgrade guide teach the same private, fixed-code constructors
and exact factory arguments.

## [2.2.2] — 2026-12-18

The registry of code blocks as it stands after the releases of
Specification 4.8.1 across the ecosystem. The code is the same as in 2.2.1.

### Changed

- `CODE-BLOCKS.md` records the releases that gave each code its own final
  class, or that it lists since 2.2.1: kariricode/grpc 6.0.0, websocket
  6.0.0, query-filter 3.0.0 (with QF_4372), rest-api 2.0.0, cli 5.0.0,
  queue 6.0.0, data-structure 2.0.0, openapi 3.0.0, console 6.0.0,
  calendar 2.0.0, saml 2.0.0, notification 3.0.0, nosql 6.0.0, async
  6.0.0, runtime 6.0.0 and framework 6.0.0 and 6.1.0; its rows name the
  releases of Specification 4.8.1.

### Added

- Claims in `CODE-BLOCKS.md`: DS 5400–5499 for kariricode/data-structure;
  FW_9370–FW_9371 and FW_9372–FW_9373 for kariricode/framework 6.2.0 and
  6.3.0; IDEM 5500–5599 for kariricode/idempotency, before its first
  release. The free blocks are 5600–5999, 6500–6999 and 7500–8099.

## [2.2.1] — 2026-12-17

The package declares KaririCode Specification 4.8.1, a patch of 4.8.0 that
changes no rule (E-093, E-094). The code is the same as in 2.2.0.

### Changed

- `extra.kariricode.spec` is 4.8.1; the README's Spec badge, Conformance
  section and quality record follow.
- CI installs the published kcode 1.9.0 PHAR, pinned by the SHA-256 its
  release publishes (`a60e91f4…`), as Specification 4.8.1 §33 asks, in place
  of the build from the devkit commit. kcode 1.9.0 bundles the manifest of
  4.8.0, so `kcode spec:check` passes with one warning: it checks the rules
  of 4.8.0, which 4.8.1 keeps.

## [2.2.0] — 2026-12-17

The package declares KaririCode Specification 4.8.0 and teaches the shape
its §8.4 gives a failure class. No type is added or removed.

### Deprecated

- The public constructors of `InvalidCodeBlockException`,
  `InvalidErrorCodeTableException` and `InvalidFailureException`, inherited
  from `ConfigurationException`: each class now declares it with
  `@deprecated 2.2.0 Private in 3.0.0`. 3.0.0 makes them private and gives
  each of the codes EX_1501 to EX_1506 its own class, with the same values
  ([ADR-006](docs/adr/ADR-006-the-shape-of-a-failure-class.md)).
  **Upgrade note:** build them through their named constructors; nothing
  in the package builds them otherwise.

### Changed

- SPEC-001 §4 and the README show the shape of a failure class of
  Specification 4.8.0 §8.4: a private constructor that fixes the code, a
  fixed text per named constructor, typed data for a handler, the exception
  built where it is thrown. The documentation fixtures follow it.
- `extra.kariricode.spec` is 4.8.0; the README carries the Spec badge.
- CI builds kcode 1.9.0 from the devkit commit its signed `v1.9.0` tag
  names (`825cd23`), checking the hash and the version, until the release
  publishes the PHAR. The README installs 1.9.0 from the release.
- `theTestsHoldOnlyTheSuitesAndWhatTheyShare` was `testsHold…`, a name
  PHPUnit read as prefixed.

### Added

- Conformance (Specification 4.8.0 §29.2): a constructor private or
  deprecated for 3.0.0; one code per class, the two classes of ADR-006
  listed with their codes; no named constructor that takes its text; no
  method outside an exception that returns one; no name that contradicts
  its declaration (§18, E-089); and `tests/Conformance/TestNamesTest.php`
  for the test names of §19.8.
- ADR-006 and `docs/quality/QD-V480-COMPLIANCE.md`.

## [2.1.14] — 2026-12-17

Registry only; the code is the same as in 2.1.13.

### Added

- Registry: kariricode/calendar claims 4900–4999 under CAL, before its
  first release (rule 3). Its codes are laid out by area: an iCalendar
  stream the reader cannot read, a recurrence rule and its expansion, an
  event, a period or a time zone, free/busy and scheduling, and a setting
  of the package.

## [2.1.13] — 2026-12-17

Registry only; the code is the same as in 2.1.12.

### Added

- Registry: kariricode/saml claims 4800–4899 under SAML, before its first
  release (rule 3). Its codes are laid out by area: a message the service
  provider cannot read, signatures and encryption, the rules of the Web
  Browser SSO profile and of logout, a setting of the package. 4800–4899
  is the lowest free block that holds them; the free blocks start at 4900.

## [2.1.12] — 2026-12-17

Tests only; the code is the same as in 2.1.11.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of `src/`
  and `tests/` to the project structure of the KaririCode Specification
  (§31); the §30 rule moves out of `SpecConformanceTest` into
  `NamedArgumentsTest.php`, where every package keeps it.

## [2.1.11] — 2026-12-16

Registry only; the code is the same as in 2.1.10.

### Added

- Registry: kariricode/redis claims 4600–4799 under RD, before its first
  release (rule 3). Its codes are laid out by area over 200 numbers, and
  4600–4799 is the lowest free block that holds them, since
  kariricode/rest-api took 4500–4599. The free blocks start at 4800.

## [2.1.10] — 2026-12-16

Registry only; the code is the same as in 2.1.9.

### Added

- Registry: kariricode/rest-api claims 4500–4599 under REST, before its
  first release (rule 3). The free blocks start at 4600.

## [2.1.9] — 2026-12-16

### Changed

- Registry: kariricode/hateoas 1.0.0 (HA_4400–HA_4470) is tagged, so its
  block moves from claimed to released, and its row lists the codes it
  throws by area.

### Fixed

- Every method call, static call and `new` with three or more arguments
  names them, as Specification 4.6.0 §30 asks: 15 calls, among them the
  constructor every coded exception calls in `CarriesErrorCode`. No
  behaviour changes.
- `SpecConformanceTest` checks the rule over `src/`, with the PHP parser
  the toolchain installs.

## [2.1.8] — 2026-12-16

Registry only; the code is the same as in 2.1.0.

### Changed

- Registry: kariricode/query-filter 1.0.0 (QF_4300–QF_4371) is tagged, so
  its block moves from claimed to released, and its row lists the codes it
  throws by area.

### Added

- Registry: kariricode/hateoas claims 4400–4499 under HA, before its first
  release (rule 3). The free blocks start at 4500.

## [2.1.7] — 2026-12-16

Registry only; the code is the same as in 2.1.0.

### Added

- Registry: kariricode/query-filter claims 4300–4399 under QF, before its
  first release (rule 3). The free blocks start at 4400.

## [2.1.6] — 2026-12-16

Registry only; the code is the same as in 2.1.0.

### Changed

- Registry: kariricode/nosql 4.2.0 releases the Search family in the
  range its row kept for it, NS_6300–NS_6307 (Elasticsearch,
  OpenSearch), so all three families of the block are released.

## [2.1.5] — 2026-12-16

Registry only; the code is the same as in 2.1.0.

### Changed

- Registry: kariricode/notification 1.0.0 (NT_4200–NT_4222) is tagged, so
  its block moves from claimed to released, and its row lists the codes it
  throws by area.
- Registry: kariricode/nosql 4.1.0 releases the Document family in the
  range its row kept for it, NS_6220–NS_6228 (MongoDB); the Search family
  stays kept.

## [2.1.4] — 2026-12-16

Registry only; the code is the same as in 2.1.0.

### Changed

- Registry: kariricode/webhook 1.0.0 (WH_4100–WH_4182) is tagged, so its
  block moves from claimed to released, and its row lists the codes it
  throws by area.

### Added

- Registry: kariricode/notification claims 4200–4299 under NT, before its
  first release (rule 3). The free blocks start at 4300.

## [2.1.3] — 2026-12-16

Registry only; the code is the same as in 2.1.0.

### Changed

- Registry: kariricode/email 1.0.0 (MAIL_3900–MAIL_3975) is tagged, so its
  block moves from claimed to released, and its row lists the codes it
  throws by area.

### Added

- Registry: kariricode/webhook claims 4100–4199 under WH, before its first
  release (rule 3). The free blocks start at 4200.

## [2.1.2] — 2026-12-16

Registry and documentation only; the code is the same as in 2.1.0.

### Changed

- Registry: kariricode/openapi 1.0.0 (OA_3800–OA_3843) is tagged, so its
  block moves from claimed to released, and its row lists the codes it
  throws by area.
- The README's license line follows the ecosystem standard.

### Added

- Registry: kariricode/email claims 3900–3999 under MAIL, before its first
  release (rule 3). The free blocks start at 4100.

## [2.1.1] — 2026-12-16

Registry and documentation only; the code is the same as in 2.1.0.

### Changed

- Registry: queue 4.0.0 (QU_4001–QU_4043) and rate-limiter 4.0.0
  (RL_8300–RL_8337) are tagged, so their blocks move from claimed to
  released, and their rows list the codes they throw by area. The QU prefix
  is no longer proposed.
- The README declares KaririCode Specification 4.6.0 and links its quality
  record; Composer gains the `perf-audit` script and `devkit.php` the
  `kariricode` quality profile.

### Added

- Registry: kariricode/openapi claims 3800–3899 under OA, before its first
  release (rule 3). The free blocks start at 3900.
- The link references of 2.0.5, 2.0.6 and 2.1.0 at the end of this file.

## [2.1.0] — 2026-12-12

Adds the classification of the protocol-agnostic error model
(KaririCode Specification ADR-001) and the bases of the five families
kariricode/contract 2.14 adds. Requires kariricode/contract `^2.14.1`: Packagist serves the commit of 2.13.0 as 2.14.0.

### Added

- `UnauthenticatedException`, `PermissionDeniedException`,
  `ConflictException`, `ResourceExhaustedException` (with
  `$retryAfterSeconds`, never below 1) and `DeadlineExceededException`:
  abstract bases, each on SPL's `\RuntimeException` and one family (ADR-005).
- `Category`: one case per family and `Internal`; `Category::of()` reads
  types only and fails closed when a Throwable has two families; a PSR-11
  container exception is `ContainerFailure` even when it is also `NotFound`.
- `Failure`: category, text for the caller, component code, field errors,
  delay and cause, built by `Failure::of()`, `Failure::invalid()` and
  `Failure::rateLimited()`. The text follows decision 3 of Specification
  ADR-001: a `ClientSafe` text where allowed, the untagged message of
  `Validation`, `Protocol` and `NotFound`, a generic text otherwise; a fault
  of the server keeps neither its message nor its code.
- `InvalidFailureException` with EX_1505 (a valid result) and EX_1506 (an
  allowed decision).
- ADR-005; psr/container in `require-dev`, for the test of the PSR-11 rule.

## [2.0.6] — 2026-12-12

The API is the same as in 2.0.0. `CarriesErrorCode` changes for the first
time since then: faster messages of printable ASCII, and named constructors
that point `getFile()` and `getLine()` at their caller.

### Changed

- An exception built by a named constructor now reports, in `getFile()`
  and `getLine()`, the line that called the named constructor instead of
  the line of `new self(...)` inside the exception class. PHP records both
  when `new` runs; the constructor copies them from frame #0 of the trace
  PHP already took, which keeps the named constructor (SPEC-001 §2.1).
- CODE-BLOCKS.md: the FW row records the codes kariricode/framework 4.2.0
  adds for its ARFA core, FW_9330–FW_9361, and the sub-blocks they use;
  9370–9399 stay unused.

### Performance

- A message made only of printable ASCII, the usual case, skips the
  neutralisation regex and the UTF-8 scrub; the tag is built by
  interpolation instead of `sprintf()`. Output is identical. Measured with
  callgrind on PHP 8.5.13 (throw, depth 10, `zend.exception_ignore_args=1`):
  17,298 to 12,948 instructions per exception, including the 1,393 the
  `getFile()`/`getLine()` change costs.

## [2.0.5] — 2026-12-11

Documentation, declarations and toolchain only; the code of `src/` is the
same as in 2.0.0. The package now conforms to KaririCode Specification
4.5.0.

### Added

- Every type carries the tier `@api`, and the README's *Compatibility*
  section states what the version number promises (ADR-004, Spec 4.5.0
  §32.3).
- Every type's docblock shows a fenced `php` example that runs; with the
  READMEs and SPEC-001, 32 examples run under `kcode docs:examples:run`
  (§17.3), after `tests/Documentation/prelude.php`.
- README sections *Limits*, *Errors*, *Conformance* and *Compatibility*, in
  English and Portuguese, and the ARFA and ASVS badges.
- SECURITY.md maps the package's control to ASVS 5.0 16.4.1.
- Quality record QD-V450-COMPLIANCE; conformance tests for the tiers, the
  runnable examples and the declarations.

### Changed

- `composer.json`: the Spec 4.5.0, ARFA 1.3 and ASVS 5.0 declarations and
  the error-code range move under `extra.kariricode`, where kcode and the
  portal read them (errata E-044).
- Code style: PER-CS 3.0 (`@PER-CS3x0`); no file changed.
- CI: KaririCode Devkit 1.6.0, verified by SHA-256, and two more steps:
  `kcode spec:check` and `kcode docs:examples:run`.

## [2.0.4] — 2026-12-07

Registry and documentation only; the code is the same as in 2.0.0.

### Changed

- Registry: the block of orm 5.0.0 (ORM_5201–ORM_5361) is released; its
  codes are thrown on the family bases of this package, and the prefix ORM
  is no longer proposed.
- Registry: the blocks of authenticator 5.0.0 (AU 8400–8499 and
  8800–8899), runtime 4.0.5 (RT_9400–RT_9430) and normalizer 3.2.0
  (NRM_3601–NRM_3640) are released; router 4.2.0 is tagged with
  RO_5007–RO_5008.
- Registry: the blocks of the 23 packages tagged on 2026-12-07 are
  released: graphql 4.0.0 (GQL), dotenv 4.5.0 (ENV), configurator 4.2.0
  (CFG), logging 4.0.0 (LOG), async 4.2.0 (AS), dependency-injection 4.0.0
  (DI), validator 3.0.0 (VAL), sanitizer 2.0.0 (SAN), transformer 3.0.0
  (TRF), serializer 2.0.0 (SER), mapper 3.1.0 (MAP), dataflow 6.0.0 (DF),
  nosql 4.0.0 (NS), service-client 4.0.1 (SC), template 4.0.0 (TM),
  circuit-breaker 4.0.0 (CB), authorization 4.0.0 (AZ), event-dispatcher
  4.1.0 (ED), observability 4.0.0 (OB), i18n 4.0.1 (I18N), tenancy 4.2.0
  (TN), framework 4.1.0 (FW) and parser 4.14.0 (PS). The rows of AS, DI,
  ED, OB, CB and AZ list the codes they throw, and the prefixes AS, DI, ED
  and OB are no longer proposed. QU (queue) and RL (rate-limiter) stay
  claimed until their tags.

## [2.0.3] — 2026-12-06

Registry and toolchain only; the code is the same as in 2.0.0.

### Changed

- Toolchain: the complexity check, the secret scan and the SBOM run from
  KaririCode Devkit 1.3.1 (`kcode complexity`, `kcode secret:scan`,
  `kcode sbom`); the copies in `tools/` are removed, and `composer
  security` also validates the manifest (ADR-003, amended 2026-12-02).
- Registry: the block of sse 4.0.0 (SSE_1600–SSE_1630) is released.
- Registry: the block of http 4.0.0 (HTTP_1700–HTTP_1766) is released; the
  list of free blocks no longer counts the blocks the protocol packages
  claimed.
- Registry: the block of websocket 4.0.0 (WS_1800–WS_1870) is released.
- Registry: the block of grpc 4.0.0 (GRPC_1900–GRPC_1950) is released.
- Registry: the block of async-primitives 4.1.0 (AP_1000–AP_1450) is
  released; 1300–1399 stays reserved for runtime detection.
- Registry: the block of eventloop 4.2.0 (EL_2000–EL_2450) is released.
- Registry: kariricode/dotenv claims 2700–2799 under ENV, the lowest free
  block of 100 codes; the blocks of runtime 4.0.5 (RT_9400–RT_9430) and
  parser 4.1.0 (9500–9999) move from proposed to claimed.
- Registry: kariricode/configurator claims 2800–2899 under CFG, the lowest
  free block of 100 codes; the 1000–1399 of its unreleased 4.2 tarball,
  which collided with async-primitives, is recorded under Collisions.
- Registry: kariricode/service-client claims 6400–6499 under SC
  (SC_6401–SC_6491), the block proposed when the 6000–6099 of its 4.0.1
  tarball collided with database; its codes shift by +400.
- Registry: kariricode/logging claims 2900–2999 under LOG, the lowest free
  block of 100 codes, before its first coded release (4.0.0).
- Registry: the claim of kariricode/graphql (2600–2699, GQL) records its
  4.0.0 codes, GQL_2601–GQL_2690, and their layout.
- Registry: kariricode/validator claims 3200–3299 under VAL, the lowest
  free block of 100 codes, before its first coded release (3.0.0).
- Registry: kariricode/sanitizer claims 3300–3399 under SAN, the lowest
  free block of 100 codes, before its first coded release (2.0.0).
- Registry: kariricode/transformer claims 3400–3499 under TRF, the lowest
  free block of 100 codes, before its first coded release (3.0.0).
- Registry: kariricode/serializer claims 3500–3599 under SER, the lowest
  free block of 100 codes, before its first coded release (2.0.0).
- Registry: kariricode/normalizer claims 3600–3699 under NRM, the lowest
  free block of 100 codes, before its first coded release (3.2.0).
- Registry: kariricode/mapper claims 3700–3799 under MAP, the lowest free
  block of 100 codes, before its first coded release (3.1.0).
- Registry: kariricode/tenancy keeps 9200–9299 under TN for its first
  coded release (4.2.0), TN_9200–TN_9242.
- Registry: kariricode/nosql keeps 6200–6399 under NS for its first
  release on this package (4.0.0), NS_6200–NS_6373; 6220–6259 and
  6300–6349 stay with the Document and Search families, which are not
  released yet.
- Registry: kariricode/framework claims 9300–9399 under FW, proposed
  since the 9000–9099 of its 4.0.1 tarball collided with console, for its
  first release (4.1.0), FW_9300–FW_9322.

## [2.0.2] — 2026-11-27

Registry update only; the code is the same as in 2.0.0.

### Changed

- Registry: the blocks of database 4.4.0 (DB_6010–DB_6121) and console
  4.6.0 (9001–9007) are released.
- Registry: the block of cli 4.1.0 (CLI_8900–CLI_8942) is released.
- Registry: the protocol packages claim the lowest free blocks before their
  first release: kariricode/sse 1600–1699 (SSE), kariricode/http 1700–1799
  (HTTP), kariricode/websocket 1800–1899 (WS), kariricode/grpc 1900–1999
  (GRPC) and kariricode/graphql 2600–2699 (GQL).

## [2.0.1] — 2026-11-27

Registry update only; the code is the same as in 2.0.0.

### Changed

- Registry: kariricode/router claims 5000–5099 under RO with its 4.1
  import (RO_5000–RO_5052); kariricode/console's row points at 4.6.0.
- Registry: the blocks of property-inspector 3.0.0, processor-pipeline
  3.0.0, class-discovery 2.0.0, router 4.1.0 and cache 4.1.0 are released;
  each row names the version and the codes it throws.

## [2.0.0] — 2026-11-27

A new package under the old name: optional bases for the exception families
of `kariricode/contract` (ADR-001), the ecosystem's registry of error-code
blocks (ADR-002), and the KaririCode Spec V4.3.3 gates through kcode
(ADR-003). **Breaking:** nothing of 1.x remains; [UPGRADE.md](UPGRADE.md)
maps it.

### Added

- Six abstract family bases, each extending the SPL class the contract
  suggests and implementing one family: `ValidationException`,
  `NotFoundException`, `ConfigurationException`, `ProtocolException`,
  `ContainerException`, `RuntimeException`.
- `ErrorCode`: a component's codes as an int-backed enum with `prefix()` and
  `block()`; exceptions expose the case as `$errorCode`.
- `CodeBlock`: a validated block of four-digit codes, with `contains()` and
  `overlaps()`.
- `ErrorCodeTable`: checks a code enum (int-backed, prefix shape, cases
  inside the block) in a component's conformance test.
- `CarriesErrorCode`: the `[PREFIX_code]` message tag; escapes for control
  characters, line separators and bidirectional controls; U+FFFD for
  invalid UTF-8; `quote()` for identifiers.
- This package's own codes, `ExceptionCode` (EX_1500–EX_1504), with
  `InvalidCodeBlockException` and `InvalidErrorCodeTableException`.
- `CODE-BLOCKS.md`: the registry of every component's block, the seven
  collisions found in the tarball review and their resolution.
- Unit and conformance suites (315 tests, MSI 100%), SPEC-001, ADR-001 to
  ADR-003, QD-V433-COMPLIANCE, SECURITY.md.
- Toolchain through KaririCode Devkit with the root configs: PHPStan max,
  Psalm level 1, PER-CS 2.0, complexity budgets, Infection, `composer
  audit` and a secret scan; CycloneDX SBOM; CI with SHA-pinned actions.

### Changed

- Requires PHP `^8.4` and `kariricode/contract` `^2.11`.

### Removed

- `AbstractException`, `ExceptionMessage`, `Contract\ErrorMessage`,
  `Contract\Throwable` and `getContext()`.
- The 25 domain classes of 1.x (`Auth\*`, `Cache\*`, `Config\*`,
  `Container\*`, `Database\*`, `Event\*`, `ExternalService\*`, `File\*`,
  `Input\*`, `Localization\*`, `Middleware\*`, `Network\*`, `Queue\*`,
  `Routing\*`, `Runtime\*`, `Security\*`, `Session\*`, `System\*`,
  `Template\*`, `Validation\*`) and their codes 1001–3102.

## 1.x

The 1.x line, up to 1.2.4, was published from
`KaririCode-Framework/kariricode-exception`; see its tags and the git
history. It stays installable with `^1.2`; 2.0.0 supersedes it.

[2.1.14]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.14
[2.1.13]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.13
[2.1.12]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.12
[2.1.11]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.11
[2.1.10]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.10
[2.1.9]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.9
[2.1.8]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.8
[2.1.7]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.7
[2.1.6]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.6
[2.1.5]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.5
[2.1.4]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.4
[2.1.3]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.3
[2.1.2]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.2
[2.1.1]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.1
[2.1.0]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.1.0
[2.0.6]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.0.6
[2.0.5]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.0.5
[2.0.4]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.0.4
[2.0.3]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.0.3
[2.0.2]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.0.2
[2.0.1]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.0.1
[2.0.0]: https://github.com/KaririCode-PHP/exception/releases/tag/v2.0.0
