# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| 2.x | yes |
| 1.x | no: superseded by 2.x (see UPGRADE.md) |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/exception/security/advisories/new),
or by e-mail to walmir.silva@kariricode.org. Please do not open a public
issue.

## Scope

The package builds exception messages. Its security properties are those
of SPEC-001 §2.2: control characters, line separators and bidirectional
controls are escaped and invalid UTF-8 is replaced, so text placed in a
message cannot forge a log line (CWE-117) or break a JSON log encoder. A
way around that filter is in scope.

Out of scope, by design: secrets, personal data or rejected values that a
component writes into its own message text. That is a rule for the author
(KaririCode Spec V4.3.3, errata E-047), not something code can detect.

## ASVS 5.0

The package declares level 1. ASVS 5.0 places its logging requirements at
level 2, and the one control this package implements serves one of them
for every component that logs its messages:

| ASVS 5.0 | Requirement | Here | Test |
|---|---|---|---|
| 16.4.1 | Logging components encode data to prevent log injection. | `CarriesErrorCode` escapes C0 and C1 controls, DEL, U+2028/U+2029 and the bidirectional controls, and replaces invalid UTF-8, in every message; `quote()` renders identifiers as JSON literals | `CarriesErrorCodeTest::neutralisesTextThatCouldForgeALogLine`, `aQuotedIdentifierStaysSafeInsideTheMessage` |
| 16.2.5 | Logging respects data protection: some data is never logged. | not enforced by code: the message text is the author's (E-047) | none |
| 16.5.1 | A generic message goes to the consumer on unexpected or security-sensitive errors. | not this package: the edge answers by family and keeps the message for the logs (README, *Catch by family at the edge*) | none |

Source: [OWASP ASVS 5.0, V16 Security Logging and Error Handling](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x25-V16-Security-Logging-and-Error-Handling.md).
