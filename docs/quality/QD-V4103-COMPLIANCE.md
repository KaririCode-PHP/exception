# QD-V4103-COMPLIANCE: kariricode/exception

**Component:** 3.0.0; measured 2026-12-27.

**Status: PASS of the measured automated gates** (G1, G4, G5 and G6)
for the runtime candidate
`e08db43ca6824ccfd1ca2fa746b72f7f15fe11f2`, tree
`c1338af2833734ff55ffb805a282466cd2c20827`, source archive SHA-256
`63f7e484cf07dffbbb436d5188a7b589c788dfa9511e679c4e21662b2c19faf5`.
This is a record of measured evidence, not a claim that its documentation-only
promotion successor or a signed release has already been admitted or published.

**Standards:** signed KaririCode Specification 4.10.3 (revision
`f59288c5ddefe818ded1db41fed4fe1a9058468b`), ARFA 1.3 level 1 and
OWASP ASVS 5.0 level 1. The prior Specification 4.8.1 declaration remains
unchanged in `composer.json`; the newer engineering review does not silently
elevate that declaration. DevKit 1.14.0 carries Specification 4.10.1 and
the first-party E-099 complexity rule; E-100 concerns Parser, not Exception.
The exact hosted G6 verification used the signed, admitted DevKit 1.14.1,
which retains the approved provider policy.

## Gates (§29.1)

| Check | DevKit command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `kcode cs:fix --check` | @PER-CS3x0, zero files to fix | clean | PASS |
| Static analysis | `kcode run phpstan analyse` | level max, zero errors, no baseline | clean | PASS |
| Type coverage | `kcode run psalm` | errorLevel 1, zero errors, no baseline | clean | PASS |
| Complexity | `kcode complexity src` | §13, cognitive ≤ 15 per E-099 | 52 methods, no breaches | PASS |
| Algorithmic cost | `kcode perf:audit` | zero findings outside baseline | zero findings | PASS |
| Instruction counts | `kcode perf:cachegrind` | §13.4 | not a request-path component; no performance numbers stated | NOT_APPLICABLE |
| Unit and conformance | `kcode test` | strict failOn flags, all suites | 417 tests, 4,155 assertions | PASS |
| Coverage | `kcode test --path-coverage` | §19.5, line and branch floors | Xdebug: 148/153 lines (96.73%), 171/184 branches (92.93%); 101/127 paths (79.53%, informative) | PASS |
| Mutation | `kcode run infection` | MSI and covered-code MSI ≥80% | 191/191 directly killed; MSI, covered-code MSI and mutation code coverage 100% | PASS |
| Conformance | `kcode test --testsuite=conformance` | §29.2 | 31 tests, 2,990 assertions | PASS |
| Security | `kcode security:scan`, `kcode secret:scan` | §24.1; all required providers complete | hosted 6/6, zero findings; fail-closed 69/374 | PASS |

The seven concrete exception types now have private constructors and one
distinct existing code apiece. The former conformance deviations were removed;
the accepted E-099 algorithm was not relaxed. No numerical baseline change
was needed. The approved server-first classification of contradictory Runtime
subfamilies was tested independently; valid single-family behavior and the
registry's numeric codes are unchanged.

## Reproduction and evidence

- [Candidate CI, run 52111848860](https://github.com/KaririCode-PHP/exception/actions/runs/52111848860)
  passed at the exact measured revision, including PHP 8.4 locked dependencies,
  PHP 8.5 lowest dependencies, the dependency review, documentation examples,
  the locked dependency audits and SBOM generation.
- Local PHP 8.4.29 with DevKit 1.14.0
  (PHAR SHA-256 `02abb14ae870e1a0c11c337f031057e48ac8541bba5bc97f5600d2f0f260e86b`)
  measured the full quality gates, dedicated Xdebug line/branch coverage and
  mutation campaign reported above. Documentation verify, lint, references and
  examples, specification check (historical declaration warning only),
  Composer validation, both ordinary locked audits and the scanner self-test
  passed. The local isolated Composer providers had no admissible network
  result; the exact hosted G6 receipt closes that limitation.
- [Exact hosted G6, run 52117334513](https://github.com/KaririCode-PHP/devkit/actions/runs/52117334513),
  artifact ID `17978823492`, ZIP SHA-256
  `792adeb8398445ea8ff4dc01cdc642e98da326eea73d906b4671ad662ffc3d43`.
  DevKit 1.14.1 PHAR SHA-256
  `1a2d56325b0b4e39a29f942567ea176c87094dc2cbdd945f2d447c1bf269d62b`.
  Owner-approved provider configuration SHA-256
  `b703af954518c72d69eab9cf33c8060a2964c374592fc427b7d09c12248dc71d` and
  medium-or-higher blocking policy SHA-256
  `7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`.
  Source and committed locks matched the independent Git objects. Every
  manifest checksum matched. Composer project and toolchain audits, Gitleaks,
  OpenGrep PHP and configuration, and Psalm taint each completed without
  a finding. Secret scan, scanner self-test, fail-closed tests, scan and
  receipt verification all exited zero. Independent DevKit
  `SecurityEvidence::verify` recomputed PASS, no reasons, for run identity
  `20d6d87b88c9d912b7d8eb1f92b4d697`, receipt SHA-256
  `7504c6f2ad66b23e8efab1c34ab9ca3bb2a4281f78a10ce011397528462d92af`.

## Release promotion and non-automated checks

This record and version metadata are the only promotion changes; no source,
test, tool configuration or lock is modified. The promotion revision must
pass the required CI and its own source-bound hosted G6 verification before
merge and signing. Its external GitHub receipts identify its exact revision
and tree; they are not self-referential hashes embedded in this record.
The pre-promotion receipt is not reused as a verdict on a different source.

G2 content review against C1–C5 (§17.1) and G3 independent no-P0 review (§29.3)
remain reviewer responsibilities, not automated scores (E-006). The independent
documentation review of promotion predecessor cf799c1 confirmed all 25 API
types have the five criteria and fenced examples, and found examples of the
deprecated public concrete constructor plus three incomplete factory signatures
in UPGRADE.md. The successor documents the strict private, fixed-code
constructor in every affected example and explicitly asserts its privacy.
The exact DevKit documentation suite runs 47 examples with no failures and
one historical illustrative signature; the existing threshold is unchanged.
The runtime source token streams, public declarations, Composer manifest and
locks are unchanged from cf799c1. No new P0 was identified in the scoped
documentation and API review; this is not a substitute for a whole-runtime
technical review. G4 retains
the explicitly declared levels, not inferred higher levels. The release
tag signature, final SBOM and publication verification are final promotion
obligations (§32.2), not asserted by this candidate record.

## Final candidate measurement (2026-12-28)

**Measured component version:** 3.0.0. Source revision `760f49d2c32cc98c361bb714e4f6c98a852f37d1`,
tree `504976de0782f9fe884138b223524253fca72d13`, Git archive SHA-256
`998ae5d9c42428aeec743038db2b5024b443f480a8c4b031cdd5e5fc08df0b63`.

- [Exact hosted CI](https://github.com/KaririCode-PHP/exception/actions/runs/52124856233)
  passed every reported required job. 417 tests / 4,155 assertions; 47 executable examples (one illustrative); 191 direct mutation kills, 100% MSI and mutation coverage.
- [Independent owner-governed G6 run](https://github.com/KaririCode-PHP/devkit/actions/runs/52214142091)
  completed on this exact candidate using signed DevKit 1.14.2. All six
  required providers completed with zero findings, every recorded exit
  was zero, and the fail-closed group passed (69 tests / 374 assertions).
- The owner-control revision was `572f8cf57cd3079cd3f070dc467e229f2178b372`;
  the manifest SHA-256 was
  `0d71d5c2398b66b4a68874bb40224d4e961f68efd9bfe8340511cde65200a3dc`.
  All receipt manifest checksums and committed lock hashes were verified,
  as were source, tree, configuration and policy. The admitted verifier
  independently recomputed a valid passing decision for receipt SHA-256
  `53f041010906bb78aec151896bde19b2afdcd3c1f4c9b0f0e0f04b03709c56d1`.
- G2 content and G3 no-P0 remain manual, non-numerical reviewer
  dispositions; earlier reviewed scope and the independently reviewed
  documentation and runtime diff remain recorded above. No broader
  certification of downstream implementations or previously unreviewed
  paths is asserted. G4 retains the declared levels. Existing normative
  compatibility dispositions remain unchanged.

This is a documentation-only promotion successor of the exact measured
candidate, not a self-referential claim. The final hosted CI, fresh
revision-bound independent G6 evidence, signed tag, SBOM and publication
verification are external promotion receipts and must be recorded against
the final candidate and release.
