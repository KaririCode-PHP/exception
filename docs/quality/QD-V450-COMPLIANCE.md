# QD-V450-COMPLIANCE: kariricode/exception 2.0.5

Quality record against KaririCode Specification 4.5.0 (§29.4). Every result
below comes from a command, not from review alone. Local evidence:
2026-12-11, PHP 8.4.28, KaririCode Devkit 1.6.0 (`kcode.phar`, SHA-256
`2fde049d8798d5543fae4a3bea3b27b962d886578d68f8545a46049871d2d726`), tools
as pinned in `devkit.php`. CI repeats the same commands on every push.

The code of `src/` is the same as in 2.0.0. What changed for 4.5.0: the
Spec, ARFA and ASVS declarations moved under `extra.kariricode` (errata
E-044), PHP-CS-Fixer moved to PER-CS 3.0, every type carries a tier
(§32.3, ADR-004), every PHP example of the documentation runs (§17.3), and
the READMEs gained *Limits*, *Errors*, *Conformance* and *Compatibility*
(§17.2).

## 1. Automated gates (§29.1)

| Gate | Command | Result |
|---|---|---|
| Code style | `composer cs-check` | 0 of 45 files to fix (PER-CS 3.0) |
| Static analysis | `composer phpstan` | PHPStan 2.3.7, level max over src and tests: no errors |
| Cognitive complexity | (PHPStan rule) | every method <= 15 |
| Type coverage | `composer psalm` | Psalm 6.19.1, error level 1: no errors, no baseline, no suppression |
| Complexity | `composer complexity` | 24 methods within the §13 budgets, 0 accepted breaches |
| Unit tests | `composer test-unit` | 297 tests, 634 assertions |
| Conformance | `composer test-conformance` | 21 tests, 1595 assertions |
| Mutation | `composer mutation` | Infection 0.35.5: 71 mutants, 71 killed, code coverage 100%, covered MSI 100% |
| Security | `composer security` | no advisory in the runtime or the toolchain; secret scan clean, self-test ok |
| Specification | `kcode spec:check` | 8 passed, 0 warnings, 0 failed |
| Examples (§17.3) | `kcode docs:examples:run` | 32 examples: 31 passed, 0 failed, 1 illustrative |

The examples are the 8 of each README, 3 of SPEC-001 and the 13 docblock
examples of `src/`, one per type. They run after
`tests/Documentation/prelude.php`, which loads the README's invoicing
classes for the examples that use them. The illustrative one is the
constructor signature in SPEC-001 §2.1.

## 2. Conformance rules (§29.2)

`tests/Conformance/SpecConformanceTest.php` runs each rule over every type
in `src/` with no tolerated deviation. The rules of QD-V433 still hold;
4.5.0 adds three:

| Rule | Status |
|---|---|
| Every type carries exactly one of `@api`, `@experimental`, `@internal` (§32.3) | pass: 13 types, all `@api` |
| The docblock of every `@api` type shows a fenced `php` example (§17.3) | pass |
| The Spec, ARFA and ASVS declarations live under `extra.kariricode`, none beside it (E-044) | pass |

`tests/Conformance/CodeBlockRegistryTest.php` keeps `CODE-BLOCKS.md` a
registry, as before.

## 3. Production-readiness gates (§29.3)

| Gate | Status |
|---|---|
| G1 all §29.1 checks pass | pass |
| G2 docs meet C1–C5 and their examples run | pass for every type |
| G3 no P0 in manual review | pass: no open P0 |
| G4 `arfa.level` and `asvs.level` declared | pass: ARFA 1.3 level 1, ASVS 5.0 level 1, under `extra.kariricode` |
| G5 no known antipattern (§18) | pass |
| G6 security gate (§24) | pass: audit and secret scan clean; log-injection neutralisation tested (CWE-117, ASVS 5.0 16.4.1) |

## 4. Documentation (§17)

| Requirement | Where |
|---|---|
| *Usage* with an example that runs | README, *Usage* |
| *Limits* (§17.4) | README, *Limits* |
| *Conformance* | README, *Conformance*; ASVS map in SECURITY.md |
| *Compatibility* (§32.3) | README, *Compatibility*; ADR-004 |
| *Security* (§24.5) | README, *Security*; SECURITY.md |

## 5. Open items

| Item | Owner |
|---|---|
| Signed tag for v2.0.5 (§32.2) | author |
| `devkit.lock` to pin the toolchain's transitive versions | Devkit |
| The seven proposed block moves (ADR-002) | each component, when it is imported |
