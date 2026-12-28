# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 3.x | yes |
| 2.x | no: end of maintenance; upgrade to 3.x (see UPGRADE.md) |
| 1.x | no: superseded by 3.x (see UPGRADE.md) |

The maintainer ended maintenance of the 2.x line on 2026-12-28. Existing
tags remain available for reproducibility, but new fixes target 3.x.

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/exception/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Scope and threat model

The package classifies exceptions and neutralises message text. It does not
receive HTTP requests, authenticate users, authorise operations, write logs,
or encode responses. Assets are the integrity of diagnostic messages and
error-code classifications, and confidentiality of internal error details.
Actors are component authors, application code, and callers whose input may
reach an exception; the trust boundary runs from application-provided
exception text and code tables to the neutralised message, and from a
Throwable to the public projection in `Failure`. The protocol adapter and
the logging sink are separate boundaries owned by the consuming application.

The threats below are hypotheses, not confirmed incidents.

| Threat | Component control | Residual risk / consuming boundary | ASVS 5.0 |
|---|---|---|---|
| Forged diagnostic lines or misleading Unicode direction (tampering) | `CarriesErrorCode` escapes C0/C1 controls, DEL, line and directional controls, and repairs invalid UTF-8 in both the prefix and message | The logging sink must still encode for its destination and protect storage | 16.4.1 |
| Internal exception detail exposed in a public response (disclosure) | `Failure::of` uses generic text and removes codes for the tested server-fault families; `Category` classifies by type | An adapter must select only public fields; `cause` is retained for internal telemetry. Authors of `ClientSafe` messages must not embed sensitive data. Component authors must implement exactly one exception family, as the contract requires. Contradictory Runtime subfamilies cannot turn a server deadline into a client fault | 16.5.1 |
| A malformed code table or non-failure passed as a failure (tampering) | Constructors reject prohibited code table shapes and invalid bounds; `Failure::invalid` and `rateLimited` refuse positive decisions | Applications must still enforce the actual transaction, authorisation and protocol controls; this package does not make those decisions | 16.5.3 |
| Credentials, personal data or rejected inputs deliberately included by an author (disclosure) | The message guidance prohibits supplying those values; `quote()` is for non-sensitive identifiers only | The package cannot infer sensitivity or erase secrets that callers explicitly supply. The author and logging policy own this risk | 16.2.5 |
| Substituted dependency, tool or published artifact (tampering) | Committed locks, audited dependency graphs, verified signed/attested DevKit installation, and signed release governance (§32) | The consumer still verifies the signed tag and the artifacts it installs | §24.2, §32 |

## ASVS 5.0

The package declares level 1.
V16 requirements below are level 2 controls with narrowly scoped component
evidence. They are not declarations of application-wide ASVS compliance.

| ASVS 5.0 | Component evidence | Test |
|---|---|---|
| 16.4.1 | Neutralise unsafe text before a consumer logs it; no claim about logging sinks | `CarriesErrorCodeTest::neutralisesTextThatCouldForgeALogLine`, `everySpecifiedControlIsNeutralisedWithoutBreakingJson`, `aMalformedPrefixCannotForgeALineOrBreakJson`, `aQuotedIdentifierStaysSafeInsideTheMessage` |
| 16.5.1 | Generic public projection for server faults; even a `ClientSafe` marker cannot override it for Runtime, Configuration, ContainerFailure or Internal | `FailureTest::aFaultOfTheServerDropsItsCodeButKeepsItsCause`, `aClientSafeTextNeverReplacesTheGenericTextOfAFaultOfTheServer`, `aClientSafeTextIsShownForADeadlineButNotForRuntimeItself`, `aContradictoryRuntimeSubfamilyKeepsTheServerClassification` |
| 16.5.3 | Refuse invalid code declarations and invalid failure construction; classify the tested ambiguous server/client types conservatively | `ErrorCodeTableTest::rejectsOtherPrefixShapes`, `rejectsACaseOutsideTheBlock`, `CodeBlockTest::rejectsInvalidBoundsWithoutRepeatingThem`, `FailureTest::aValidResultIsNoFailure`, `anAllowedDecisionIsNoFailure`, `CategoryTest::aThrowableWithTwoFamiliesTakesTheOneThatFailsClosed` |
| 15.1.1 | Risk-based vulnerability remediation targets, exceptions and expiry are documented below. Operational adherence is maintainer-owned | Remediation policy and private incident records, when applicable |
| 15.2.1 | Audit both exact committed dependency graphs; remediate advisories according to the targets below | `composer security`; mandatory owner-bound G6 dependency providers |
| 16.2.5 | Not enforced by this package: the message text is the author's (E-047) | Not claimed |

Sources: [OWASP ASVS 5.0, V15 Secure Coding and Architecture](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x24-V15-Secure-Coding-and-Architecture.md) and [OWASP ASVS 5.0, V16 Security Logging and Error Handling](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x25-V16-Security-Logging-and-Error-Handling.md).

The tagged `fail-closed` PHPUnit group exercises rejection, redaction and
neutralisation with synthetic values. Run it through
`kcode test --group=fail-closed --fail-on-empty-test-suite`. A passing
group alone does not establish G6 (§24): the complete owner-bound security
scan must finish with its independently supplied configuration and policy.

## Supply chain

The only direct runtime dependency is `kariricode/contract` for the
exception families and result contracts. `psr/container` is a development
dependency for the PSR-11 boundary tests. The locked runtime/development
graph is in `composer.lock`; the independently installed DevKit graph is
in `devkit.lock`. Both locks are audited by `composer security`, which
also runs the secret scans and fail-closed controls. The full G6 scan is
`kcode security:scan` under the trusted owner configuration and policy.

The CI installer verifies the pinned signed DevKit tag, source revision,
PHAR checksum and provenance before use. Generate the CycloneDX SBOM with
`composer sbom`. A release requires the signed tag of the exact released
revision and the applicable security, quality and supply-chain evidence.

## Handling reports

The maintainer aims to acknowledge reports within seven calendar days and
triage within fourteen. Reproduce only in an authorised isolated environment,
use synthetic values, validate fixes through all applicable gates, and
coordinate disclosure privately. These are targets, not service guarantees.

### Risk-based remediation targets (ASVS 5.0 15.1.1)

Track a confirmed vulnerability from its confirmation in private triage.
For suspected active exploitation or critical impact, begin triage and
containment immediately. The following owner-approved targets are calendar
days from confirmation, not service guarantees:

| Risk | Remediation target |
|---|---:|
| Actively exploited or critical | 7 days |
| High | 30 days |
| Medium | 90 days |
| Low | 180 days |

Assess actual impact and exploitability, including exposure and available
mitigation. Where the target cannot be met, the maintainer records the
reason, interim mitigation, expiry date and accountable owner in the private
record. Review the exception before expiry; do not let an expired exception
silently extend the target. Exceptions do not waive the release security
gate or authorise shipping an incomplete scan. Re-evaluate the target when
risk increases; the shorter applicable target takes precedence.
