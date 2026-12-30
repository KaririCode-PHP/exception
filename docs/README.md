# kariricode/exception — Documentation

Index of the design records for version 3.1.0. The specification states
what the package contains and promises, the ADRs state why, and the quality
record states what has been verified.

| Document | Kind | Subject |
|---|---|---|
| [SPEC-001](spec/SPEC-001-exception.md) | Specification | public API, message format, `ErrorCodeTable` rules, invariants, use in a component |
| [ADR-001](adr/ADR-001-family-bases-over-the-contract.md) | Decision | optional abstract bases per contract family, codes as enums, safe messages, no context bag |
| [ADR-002](adr/ADR-002-code-block-registry.md) | Decision | `CODE-BLOCKS.md` as the registry of record; resolution rule; the seven moves |
| [ADR-003](adr/ADR-003-toolchain-through-kcode.md) | Decision | Spec V4.3.3 gates through KaririCode Devkit with the root configs |
| [ADR-004](adr/ADR-004-compatibility-promise.md) | Decision | every public type is `@api`; what the version number promises and what it leaves out |
| [ADR-005](adr/ADR-005-failure-classification.md) | Decision | five more family bases; `Category` and `Failure`, one classification for every protocol edge (Specification ADR-001); fail closed; PSR-11 lookups are faults of the server |
| [ADR-006](adr/ADR-006-the-shape-of-a-failure-class.md) | Decision | the shape of §8.4 in Specification 4.8.0: public concrete constructors deprecated in 2.2.0 and private in 3.0.0, one code per class, the guidance components copy |
| [QD-V4120-COMPLIANCE](quality/QD-V4120-COMPLIANCE.md) | Quality record | gate results of 3.1.0 against Specification 4.12.0 |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Quality record | gate results of 3.0.1 against Specification 4.11.0 |
| [QD-V4103-COMPLIANCE](quality/QD-V4103-COMPLIANCE.md) | Quality record | gate results of 3.0.0, reviewed against Spec 4.10.3 |
| [QD-V480-COMPLIANCE](quality/QD-V480-COMPLIANCE.md) | Quality record | gate results against Spec 4.8.1, measured in CI |
| [QD-V460-COMPLIANCE](quality/QD-V460-COMPLIANCE.md) | Quality record | gate results against Spec 4.6.0, measured in CI |
| [QD-V450-COMPLIANCE](quality/QD-V450-COMPLIANCE.md) | Quality record | gate results against Spec 4.5.0, the examples run, the tiers |
| [QD-V433-COMPLIANCE](quality/QD-V433-COMPLIANCE.md) | Quality record | gate results against Spec V4.3.3, for 2.0.0 |
| [CODE-BLOCKS.md](../CODE-BLOCKS.md) | Registry | every component's block of error codes |
| [UPGRADE.md](../UPGRADE.md) | Guide | from 1.x to 2.0 and from 2.x to 3.0 |

## Architecture at a glance

```text
 kariricode/contract    ExceptionInterface ─┬─ Validation ─ NotFound ─ Configuration
 (interfaces only)                          └─ Protocol ─ ContainerFailure ─ Runtime
          ▲ implements
 kariricode/exception   ValidationException … RuntimeException   (abstract, SPL parent + 1 family)
                        CarriesErrorCode    [PREFIX_code] tag, neutralised text, quote()
                        ErrorCode · CodeBlock · ErrorCodeTable    codes as enums, checked blocks
          ▲ extends (optional)
 component              <Component>Code enum + one final class per failure
```
