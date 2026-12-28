# QD-V4110-COMPLIANCE: kariricode/exception

Quality record of version 3.0.1 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`fb97c99f3`](https://github.com/KaririCode-PHP/exception/commit/fb97c99f3dce4915a6ebbfaba9348452b87710cd),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 70 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 52 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 25 files, 0 findings, 0 accepted | pass |
| Instruction counts | `kcode perf:cachegrind` | required on the request path or with a stated performance number (§13.4) | none declared: the README states no performance number, and an exception is built only when an operation fails (E-078) | not applicable |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 417 tests, 4,155 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 96.73% (148 of 153); branches: 95.53% (171 of 179) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 100%, 191 mutants | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 31 tests, 2,990 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 69 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 47 run, 1 illustrative | pass |

## Reproduction

[CI run 52354021537](https://github.com/KaririCode-PHP/exception/actions/runs/52354021537) ran every check above except coverage,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`fb97c99f3dce4915a6ebbfaba9348452b87710cd`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review checked both READMEs, SECURITY.md and each row of the 2.x to 3.0 upgrade table by running the named constructors. This review read every later change, the 3.0.1 changelog section and the English README; it listed for correction one stale link in the Portuguese README and two stale statements in the specification. |
| G3: a manual review for P0 issues | Accepted, no P0 | The earlier manual review found no critical defect after probing log neutralisation, public texts, contradictory exception families and code tables. With comments removed, src/ is identical to 3.0.0, and the 69 fail-closed tests pass. |
| G4: the declared levels have evidence | Accepted | The declared levels, ARFA 1.3 level 1 and ASVS 5.0 level 1, agree in composer.json, both READMEs, the specification and SECURITY.md. The earlier review confirmed the code and the tests behind the ASVS rows; neither has changed since. |

The decision covers the commits after that revision as well: they add 3 corrections of documents in the reviewer's own words and this record,
and change nothing else.

The review covers the exception bases, the classification of failures and the code tables, not the way an application writes logs or responses. The package cannot keep secrets out of a message that its author writes; the README and SECURITY.md state this limit. The full test suites and the static analysis were not repeated by the reviewer. No open point was left.
