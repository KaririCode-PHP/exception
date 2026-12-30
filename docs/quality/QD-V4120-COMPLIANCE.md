# QD-V4120-COMPLIANCE: kariricode/exception

Quality record of version 3.1.0 against KaririCode Specification 4.12.0 (§29.4).
The gates ran on 2026-12-30 on revision [`fab704bb5`](https://github.com/KaririCode-PHP/exception/commit/fab704bb56f17cb71cbe567d6aac56c8a32bfe3e),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.12.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, is decided from the receipt of the exact commit of the release (§24.7), so its
result cannot be in this file: the GitHub release publishes the receipt and the SHA-256 of its `SHA256SUMS`.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 70 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 52 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 25 files, 0 findings, 0 accepted | pass |
| Instruction counts | `kcode perf:cachegrind` | required on the request path or with a stated performance number (§13.4) | none declared: the README states no performance number, and an exception is built only when an operation fails (E-078) | not applicable |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 417 tests, 4,155 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 96.73% (148 of 153); branches: 92.93% (171 of 184) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 100%, 191 mutants | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 31 tests, 2,990 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 69 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 7 checks passed, 1 warning: DevKit 1.15.0 checks against 4.11.0, and neither 4.11.1 nor 4.12.0 changed a check | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 47 run, 1 illustrative | pass |

`src/` is the one of 3.0.1. Its record counts the same 171 covered branches, but of 179: how many branches
Xdebug finds depends on the settings of PHP, and OPcache was off this time.

## Both major versions of Contract

3.1.0 accepts kariricode/contract `^2.14.1 || ^3.0`.

| Contract | PHP | What ran | Result |
|---|---|---|---|
| 2.14.1, the lowest version accepted | 8.5.14 | the tests, in the CI run below | 417 tests pass |
| 2.16.0, the version in `composer.lock` | 8.4.29 | every check above, in the CI run below | pass |
| 2.18.0 | 8.4.29 | the tests, PHPStan, Psalm, style and complexity, on a clean clone | 417 tests pass, no error |
| 3.0.0 before its release, commit [`880f388`](https://github.com/KaririCode-PHP/contract/commit/880f388da6e816ede32deeb128f9848c09eddb14) | 8.4.29 | the same, on a clean clone | 417 tests pass, no error |

CI does not run the last two rows.

Eleven libraries of the ecosystem require this package and not kariricode/contract, so they receive the version of
Contract that this one accepts. The latest release of each was tested with its locked versions, and again with this
revision and that commit of Contract 3.0.0. Both runs gave the same result: every test passes, and PHPStan reports
no error.

| Library | Tests |
|---|---|
| email 3.1.0 | 475 |
| graphql 6.1.0 | 644 |
| hateoas 3.2.0 | 685 |
| http 6.3.0 | 981 |
| idempotency 1.2.0 | 411, of which 96 were skipped: they need a database or Redis |
| notification 3.1.0 | 109 |
| openapi 3.2.0 | 306 |
| router 6.1.0 | 363 |
| sse 6.1.0 | 125 |
| webhook 3.1.0 | 490 |
| websocket 6.1.0 | 407 |

## Reproduction

[CI run 52766140216](https://github.com/KaririCode-PHP/exception/actions/runs/52766140216) ran every check above except coverage,
which CI does not repeat. Coverage ran on the same revision: lines with PCOV and PHP 8.4.29, and branches with Xdebug and
PHP 8.4.27, in a container without network (PHPUnit with `--path-coverage`).

## Not automated

An independent reviewer decided these gates on 2026-12-30, on revision
`87c1177218d035354020782568e5599b24340aa1`. The reviewer is an AI agent (Claude) that wrote
none of the changes. It refused G2 on that revision, because step 1 of the guide from 1.x still asked
for 2.x, and accepted it with the text that it wrote for the correction. That text is in this release.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted with the reviewer's text | The reviewer compared the changed statements with the code, `composer.json`, Packagist and Composer's own resolution, and opened each new link. |
| G3: a manual review for P0 issues | Accepted, no P0 | `src/` is the one of 3.0.1. By Reflection, the Contract types that it uses are the same in 2.14.1, 2.16.0, 2.18.0 and 3.0.0. The reviewer ran the 417 tests, PHPStan, Psalm, style and complexity with 2.16.0, 2.18.0 and 3.0.0, and all pass. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 1 agree in `composer.json`, README, SPEC-001 and SECURITY.md. The 14 tests that SECURITY.md names exist and are part of the suite that passes. |

The decision covers the commits after that revision as well: they add the reviewer's corrections of UPGRADE.md
and of both READMEs, in its own words, and this decision, and change nothing else.

The reviewer measured the coverage again and tested the eleven libraries itself, with the results stated above. It read
the mutation result in the CI run and did not repeat it, ran nothing on PHP 8.5, and did not run the 96 tests of
idempotency that need a database or Redis.
