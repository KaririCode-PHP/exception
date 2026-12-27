# Error-code blocks of the KaririCode ecosystem

This file is the registry of record for the numeric codes that KaririCode
components return from `getCode()`. KaririCode Spec V4.3.3 §8.4 identifies a
failure by its `kariricode/contract` exception family plus that code, so the
code alone must point to one component. The registry exists because it did
not: the review of the component tarball found seven pairs of components
claiming the same codes (see [Collisions](#collisions)). ADR-002 records the
decision; `tests/Conformance/CodeBlockRegistryTest.php` checks this file in
CI.

The file ships with the package, and the table format below is stable, so a
component's own conformance test may read it from
`vendor/kariricode/exception/CODE-BLOCKS.md`.

## Rules

1. A code has four digits, 1000–9999. A block is a contiguous run of codes;
   blocks never overlap.
2. A component may hold more than one block, always under one prefix. The
   prefix opens its messages, `[RL_8300] …`, and has the shape
   `[A-Z][A-Z0-9]{1,3}`; two packages never share one.
3. A component claims a block with a change to this file, before its first
   coded exception is released. Take the lowest free block that fits; a
   block of 100 codes is the norm.
4. Codes are stable API. A retired code is never reused, and a moved block
   lists the old numbers in the component's upgrade notes.
5. When two claims collide, the block stays with (a) the component that
   already released codes from it; otherwise (b) the component the tarball
   inventory marks as reviewed, over one it does not; otherwise (c) the one
   that throws more codes from it. The other component takes the nearest
   free block of the same size and shifts its codes by a constant offset, so
   its internal layout survives (ADR-002).

Status: **released**: a tagged release throws codes from the block;
**claimed**: the latest reviewed version uses or documents it, not yet
released; **proposed**: assigned by rule 5, applied when the component is
imported; **reserved**: kept free on purpose.

## Blocks

| Block | Prefix | Package | Status | Notes |
|---|---|---|---|---|
| 1000–1499 | AP | kariricode/async-primitives | released | 4.1.0 (AP_1000–AP_1450): retry and fallback, pools, time limits, process signals, configuration; 1300–1399 reserved for runtime detection |
| 1500–1599 | EX | kariricode/exception | released | 2.0.0: mistakes in a code table (`ExceptionCode`); 2.1.0 adds EX_1505–EX_1506, a failure built from an outcome that is not one; 3.0.0 candidate assigns each existing code its own final class (ADR-006) |
| 1600–1699 | SSE | kariricode/sse | released | 6.0.1 (SSE_1600–SSE_1630): event fields, configuration, the output stream, the router normalizer; one final class per code since 6.0.0 (sse ADR-007); the codes date from 4.0.0 |
| 1700–1799 | HTTP | kariricode/http | released | 6.0.1 (HTTP_1700–HTTP_1766): message arguments, URIs, streams, uploaded files, the SAPI emitter, configuration; one final class per code since 6.0.0 (http ADR-009); the codes date from 4.0.0 |
| 1800–1899 | WS | kariricode/websocket | released | 4.0.0 (WS_1800–WS_1870): frames and close payloads from the peer, the opening handshake, messages the application sends, connections and the server socket, configuration, the router normalizer; 6.0.0: one final class per code (websocket ADR-008): frames 1800–1814, the handshake 1820–1831, messages the application sends 1840–1845, the connection and the server 1850–1851, configuration 1860–1863, the normalizer 1870; 1840–1845 and 1870 become Configuration failures |
| 1900–1999 | GRPC | kariricode/grpc | released | 4.0.0 (GRPC_1900–GRPC_1950): calls ended with a status, values from a client or the transport, length-prefixed messages, configuration, the router normalizer; 6.0.0: one final class per code (grpc ADR-008): the status 1900, values 1910–1920, framing 1930–1931, configuration 1940–1945, the normalizer 1950; 1916, 1920 and 1950 become Configuration failures |
| 2000–2499 | EL | kariricode/eventloop | released | 6.0.0 (EL_2000–EL_2450): the loop and fiber suspensions, callback ids, timers, streams, signals, cancellation; one final class per code (eventloop ADR-013); the codes date from 4.2.0 |
| 2500–2599 | PI | kariricode/property-inspector | released | 3.0.0 (2503–2523); 2.1.0 used 2501–2506 |
| 2600–2699 | GQL | kariricode/graphql | released | 6.0.1 (GQL_2601–GQL_2690): the type system 2600–2629, the operation model 2630–2639, coercion 2640–2649, execution 2650–2659, the router normalizer 2680–2689, settings 2690–2699; one final class per code since 6.0.0 (graphql ADR-009), released as 6.0.1; the 4.0 tarball threw uncoded exceptions |
| 2700–2799 | ENV | kariricode/dotenv | released | 4.5.0 (ENV_2700–ENV_2761): .env syntax, loading, configuration and keys, validation, conversion, encryption, the cache; earlier releases threw uncoded exceptions |
| 2800–2899 | CFG | kariricode/configurator | released | 6.0.0 (CFG_2800–CFG_2860): access to a built configuration, files, parsing, interpolation and casts, encryption, schema validation, merging; one final class per code (configurator ADR-014); 1.0.0 threw uncoded exceptions, and the unreleased 4.2 tarball used 1000–1399 (see Collisions) |
| 2900–2999 | LOG | kariricode/logging | released | 4.0.0 (LOG_2901–LOG_2990): log levels, channels, logger definitions, trace context, entries a handler did not deliver, settings; 1.x threw uncoded exceptions and the 4.0 tarball no codes |
| 3000–3049 | AS | kariricode/async | released | 6.0.0 (AS_3002–AS_3040): configuration 3002, promises 3012–3016, channels 3020–3024, workers 3030–3032, scheduling 3040; one final class per code (async ADR-011); the codes date from 4.2.0 |
| 3100–3169 | DI | kariricode/dependency-injection | released | 4.0.0 (DI_3100–DI_3162) |
| 3200–3299 | VAL | kariricode/validator | released | 3.0.0 (VAL_3201–VAL_3240): rule definitions and the registry 3200–3219, settings and container bindings 3220–3229, the outcome of a validation 3230–3239, the integrations 3240–3249; earlier releases threw uncoded exceptions |
| 3300–3399 | SAN | kariricode/sanitizer | released | 2.0.0 (SAN_3301–SAN_3340): rule definitions and the registry 3300–3319, container bindings 3320–3329, the integrations 3340–3349; earlier releases threw uncoded exceptions |
| 3400–3499 | TRF | kariricode/transformer | released | 3.0.0 (TRF_3401–TRF_3440): rule definitions and the registry 3400–3419, container bindings 3420–3429, the integrations 3440–3449; earlier releases threw uncoded exceptions |
| 3500–3599 | SER | kariricode/serializer | released | 2.0.0 (SER_3501–SER_3560): the registry, parameters and attributes 3500–3519, data and payloads 3520–3539, container bindings 3540–3549, the integrations 3560–3569; earlier releases threw uncoded exceptions |
| 3600–3699 | NRM | kariricode/normalizer | released | 3.2.0 (NRM_3601–NRM_3640): rules, definitions and attribute arguments 3600–3619, container bindings 3620–3629, properties and attributes 3630–3639, the integrations 3640–3649; earlier code on main threw uncoded exceptions |
| 3700–3799 | MAP | kariricode/mapper | released | 3.1.0 (MAP_3701–MAP_3740): rule definitions, field maps and the registry 3700–3719, container bindings 3720–3729, properties and #[Map] declarations 3730–3739, the integrations 3740–3749; the 3.1 tarball threw uncoded exceptions |
| 3800–3899 | OA | kariricode/openapi | released | 3.0.0 (OA_3800–OA_3843): the model 3800–3810, the document 3820–3828, schema generation 3840–3843; one final class per code (openapi ADR-007); the codes date from 1.0.0 |
| 3900–3999 | MAIL | kariricode/email | released | 3.0.0 (MAIL_3900–MAIL_3975): the message and its parts 3900–3913, the settings of a transport 3920–3929, the SMTP dialog 3930–3933, the connection 3940–3944, the outcome of a delivery 3950–3975; one final class per code (email ADR-007); the codes date from 1.0.0 |
| 4000–4099 | QU | kariricode/queue | released | 4.0.0 (QU_4001–QU_4043): configuration 4000–4009, drivers 4010–4019, jobs and dispatch input 4020–4029, workers 4030–4039, serialization 4040–4049; 4.1.0 throws the same codes; 6.0.0: one final class per code (queue ADR-019) |
| 4100–4199 | WH | kariricode/webhook | released | 3.0.0 (WH_4100–WH_4182): a message and its request 4100–4105, the configuration 4120–4128, verification 4140–4145, the HTTP exchange 4160–4167, the endpoint's answer 4180–4182; one final class per code (webhook ADR-008); the codes date from 1.0.0 |
| 4200–4299 | NT | kariricode/notification | released | 3.0.0 (NT_4200–NT_4222): a notification and its recipient 4200–4203, the notifier's channels 4220–4222; one final class per code (notification ADR-006); the codes date from 1.0.0 |
| 4300–4399 | QF | kariricode/query-filter | released | 1.0.0 (QF_4300–QF_4371): a query the policy refuses 4300–4309, a policy or a compiler set up wrong 4370–4371; 3.0.0: one final class per code (query-filter ADR-006), and QF_4372 for a query object the application builds of the wrong form |
| 4400–4499 | HA | kariricode/hateoas | released | 3.0.0 (HA_4400–HA_4470): a link or a URI template built wrong 4400–4404, a resource, a collection or a page built wrong 4420–4425 (4425, a query of the request that page links cannot carry, since 3.0.0), what a representation cannot carry 4440–4444, a renderer or page links set up wrong 4470; one final class per code (hateoas ADR-006); the codes date from 1.0.0 |
| 4500–4599 | REST | kariricode/rest-api | released | 1.0.0 (REST_4500–REST_4570): a request the API cannot serve as sent 4500–4506 (negotiation, content, preconditions), a precondition that does not hold 4520, a setting of the package 4570; 2.0.0: one final class per code (rest-api ADR-006) |
| 4600–4799 | RD | kariricode/redis | claimed | 1.0.0: configuration 4600–4619, connections 4620–4649, the protocol 4650–4659, server error replies 4660–4699, cluster topology 4700–4729, Sentinel 4730–4749, credentials 4750–4759, commands refused before sending 4760–4779, the higher-level modules 4780–4799 (kariricode/redis SPEC-001 §9.1) |
| 4800–4899 | SAML | kariricode/saml | released | 2.0.0 (SAML_4800–SAML_4883): a message the service provider cannot read 4800–4819, signatures and encryption 4820–4849, the rules of the Web Browser SSO profile and of logout 4850–4879, a setting of the package 4880–4899; one final class per code (saml ADR-007) |
| 4900–4999 | CAL | kariricode/calendar | released | 2.0.0 (CAL_4900–CAL_4980): an iCalendar stream the reader cannot read 4900–4919, a recurrence rule and its expansion 4920–4939, an event, a period or a time zone 4940–4959, free/busy and scheduling 4960–4979, a setting of the package 4980–4999; one final class per code (calendar ADR-007) |
| 5000–5099 | RO | kariricode/router | released | 6.0.1 (RO_5000–RO_5052), on the family bases of this package; one final class per code since 6.0.0 (router ADR-010); 4.2.0 added RO_5007–RO_5008 (constraints, router ADR-004 and ADR-005); moved from 5100–5159, codes shift by −100 (router ADR-007) |
| 5100–5199 | DF | kariricode/dataflow | released | 8.0.1 (DF_5100–DF_5136); one final class per code since 8.0.0 (dataflow ADR-022); the block dates from 6.0.0 |
| 5200–5399 | ORM | kariricode/orm | released | 7.0.0 (ORM_5201–ORM_5361), one final class per code (orm ADR-022): mapping 5201–5210 and 5341–5351, hydration 5211–5215, statements and query definitions 5221–5229 and 5331, cursors 5230, transactions and locks 5231–5236, entities not found 5241–5242, soft delete 5251–5253, read-only entities 5261, tenancy 5271–5272, connections 5281, migrations 5291–5297, specifications 5301–5302, repositories 5311–5312, flush listeners 5321, service bindings 5361; on the family bases of this package; 9000–9499, used up to 4.8.0, retired in 4.8.1 |
| 5400–5499 | DS | kariricode/data-structure | released | 2.0.0 (DS_5400–DS_5470): calls the calling code got wrong 5400–5469, invariants of the structures 5470–5499; one final class per code (data-structure ADR-001) |
| 5500–5599 | IDEM | kariricode/idempotency | released | 1.0.0 (IDEM_5500–IDEM_5570): a key out of the format the API publishes 5500–5519, a claim completed or abandoned that was not acquired 5520–5539, the store of the keys 5540–5569 (unreachable 5540, a record that does not read 5541), a setting of the package 5570–5599; one final class per code (idempotency ADR-004) |
| 5600–5699 | MCP | kariricode/mcp | claimed | no coded release yet: the package holds specifications only (ai-platform ADR-003) |
| 5700–5799 | AIP | kariricode/ai-platform | claimed | no coded release yet: the package holds specifications only (ai-platform ADR-003) |
| 5800–5899 | AIA | kariricode/ai-agent | claimed | no coded release yet: the package holds specifications only (ai-platform ADR-003) |
| 5900–5999 | AIK | kariricode/ai-knowledge | claimed | no coded release yet: the package holds specifications only (ai-platform ADR-003) |
| 6000–6199 | DB | kariricode/database | released | 4.4.0 (DB_6010–DB_6121) |
| 6200–6399 | NS | kariricode/nosql | released | 4.0.0 (NS_6200–NS_6373): connections 6200–6219, key-value commands and transactions 6260–6299, 6350–6369 unused (the tarball's serializers), configuration and the registry 6370–6399; 4.1.0 (NS_6220–NS_6228): the Document family 6220–6259 (MongoDB); 4.2.0 (NS_6300–NS_6307): the Search family 6300–6349 (Elasticsearch, OpenSearch); 6.0.0: one final class per code on the kariricode/exception family bases (nosql ADR-022), unexpected replies 6228, 6261 and 6307 Runtime; the 4.0.0 tarball used the same layout on its own `\RuntimeException` base |
| 6400–6499 | SC | kariricode/service-client | released | 4.0.1 (SC_6401–SC_6491): service and transport lookup, connections and timeouts, transport errors and response size, the upstream status, response and payload encoding, the open circuit, closed channels, request headers, methods and paths, configuration; the 4.0.1 tarball used 6000–6099 (see Collisions), codes shift by +400 |
| 7000–7099 | TM | kariricode/template | released | 4.0.0 (TM_7001–TM_7059) |
| 7100–7199 | CB | kariricode/circuit-breaker | released | 4.0.0 (CB_7100–CB_7131) |
| 7200–7299 | — | examples, fixtures and documentation | reserved | never thrown by a released package; this package's tests use it |
| 7300–7499 | AZ | kariricode/authorization | released | 4.0.0 (AZ_7310–AZ_7360) |
| 8100–8199 | ED | kariricode/event-dispatcher | released | 4.1.0 (ED_8110–ED_8154) |
| 8200–8249 | OB | kariricode/observability | released | 6.0.0 (OB_8200–OB_8242); one final class per code (observability ADR-024); the codes date from 4.0.0 |
| 8300–8399 | RL | kariricode/rate-limiter | released | 4.0.0 (RL_8300–RL_8337): caller errors 8300–8309, the store 8310–8319, the registry 8320–8329, configuration 8330–8339, 8340–8399 unused; contract ADR-004 |
| 8400–8499 | AU | kariricode/authenticator | released | 7.0.0 verification layer (8400–8407, 8410–8426); one final class per code (authenticator ADR-015); the codes date from 5.0.0; 4.2.0 was never tagged; prefix proposed |
| 8500–8599 | PP | kariricode/processor-pipeline | released | 3.0.0 (8501–8530), enforced by its conformance suite; prefix proposed |
| 8600–8699 | CA | kariricode/cache | released | 6.0.0 (8600–8653); one final class per code (cache ADR-017); the codes date from 4.1.0; prefix proposed |
| 8700–8799 | CD | kariricode/class-discovery | released | 2.0.0 (8701–8740); prefix proposed |
| 8800–8899 | AU | kariricode/authenticator | released | 7.0.0 login layer, one final class per code (authenticator ADR-015) (8800–8803, 8805, 8810–8811, 8834, 8860, 8864, 8870, 8880–8883, 8890–8892; ADR-012); moved from 8500–8599, codes shift by +300 (4.1 codes by +1790) |
| 8900–8999 | CLI | kariricode/cli | released | 4.1.0 (8900–8942, contract families; ADR-009); moved from 8600–8699 by +300 before release; 5.0.0: one final class per code (cli ADR-014), 8920 and 8942 Configuration, 8940 Conflict |
| 9000–9099 | CN | kariricode/console | released | 6.0.1 (CN_9001–CN_9030): the run of a command 9001–9012 (what the operator typed, a command or loader that failed, output that could not be written, a request the normalizer does not claim), what the code of a command got wrong 9020–9030 (definitions, registrations, prompts, streams, spans, progress bars); one final class per code since 6.0.0 (console ADR-019); 4.6.0 threw 9001–9007 without the prefix |
| 9100–9199 | I18N | kariricode/i18n | released | 6.0.0 (9100–9135, 9160–9161); one final class per code (i18n ADR-I18N-010); 9100–9135 date from 4.0.1 |
| 9200–9299 | TN | kariricode/tenancy | released | 4.2.0 (TN_9200–TN_9242): identification 9200–9209, the registry and its hooks 9210–9219, scopes and isolation data 9220–9229, the loader 9230–9239 (9230 unused), configuration 9240–9249; on the family bases of this package; the 4.0.1 and 4.1.0 tarballs threw uncoded exceptions |
| 9300–9399 | FW | kariricode/framework | released | 4.1.0 (FW_9300–FW_9322): the application's configuration 9300–9309, the boot 9310–9319, the HTTP kernel 9320–9329; 4.2.0 adds the ARFA core (FW_9330–FW_9361; framework ADR-015): the state 9330–9339, the pipeline 9340–9349, the preparation 9350–9359, the adaptive control 9360–9369, 9370–9399 unused; on the family bases of this package; the 4.0.1 tarball's string codes FW-9000–FW-9042 in 9000–9099, console's block, are not carried over; 6.0.0: one final class per code (framework ADR-019), 9332, 9344 and 9350 Configuration; 6.1.0 (FW_9305–FW_9307, FW_9323): the package manifest 9305–9307, a middleware listed twice in a stack 9323 (framework ADR-021); 6.2.0 (FW_9370–FW_9371): the adapters of the Integration namespace 9370–9379, an encoder of a console command that answers no exit code 9370, a queued job whose input the flow rejects 9371, 9380–9399 unused (framework ADR-022); 6.3.0 (FW_9372–FW_9373): an encoder of a gRPC method that answers no GrpcResponse 9372, a GraphQL field whose arguments the flow rejects 9373 (framework ADR-023) |
| 9400–9499 | RT | kariricode/runtime | released | 4.0.5 (RT_9400–RT_9430), on the family bases of this package; moved from 9100–9199 by +300 before release (runtime ADR-008); 6.0.0: one final class per code (runtime ADR-010): drivers and the environment 9400–9403, worker settings and the listen address 9410–9411, the container 9420, the sandbox 9430 |
| 9500–9999 | PS | kariricode/parser | released | 4.1.0: diagnostics of the lexer 9500–9599, syntax 9600–9699, binder 9700–9799, type checker 9800–9899, grammar 9900–9989; exceptions PS_9900 and PS_9990; moved from 9000–9999 by +500 before release (parser ADR-011); 5.0.0: one final class per code (parser ADR-024), PS_9900 `DuplicateGrammarException`, PS_9990 `MissingStatementContextException` and PS_9991 `UnprintableNodeException`, all Configuration, behind the `ConfigurationException` interface |

Free blocks of 100 or more codes: 6500–6999, 7500–8099.

## Collisions

Found in the tarball review of 2026-11-27, over the latest version of each
component. "Moves" applies rule 5.

| Claim | Claimed by | Collides with | Resolution |
|---|---|---|---|
| 5100–5159 | router 4.0.0 (02-ok) | dataflow 6.0.0 (02-ok), DF_5100–DF_5139 | both reviewed, dataflow throws more codes: router moves to 5000–5099 |
| 6000–6099 | service-client 4.0.1 (unmarked) | database 4.4.0 (02-ok) | database is reviewed: service-client moves to 6400–6499 and claims it before its first coded release (service-client ADR-006) |
| 8500–8599 | authenticator 4.2.0 login layer (02-ok) | processor-pipeline 4.0.0 (01-ok-gh) | both reviewed; processor-pipeline throws 8500–8599, the login layer only reserves it: the login layer moves to 8800–8899 |
| 8600–8699 | cli 4.1.0 (02-ok), CLI_8600–CLI_8642 | cache 4.1.0 (02-ok), 8600–8659 | both reviewed, cache throws more codes: cli moves to 8900–8999 |
| 9000–9099 | framework 4.0.1 (unmarked), FW_9000–FW_9059 | console 4.5.0 (02-ok) | console is reviewed: framework moves to 9300–9399 |
| 9100–9199 | runtime 4.0.5 (unmarked), RT_9100–RT_9130 | i18n 4.0.1 (unmarked), 9100–9135 | neither reviewed, i18n throws more codes: runtime moves to 9400–9499 |
| 9000–9999 | parser 4.1.0 (unmarked) | console, i18n, tenancy, framework, runtime | parser moves to 9500–9999; its five passes keep 100 codes each, and the codes it now keeps in 9500–9999 (9500, 9501, 9999) move inside that layout on import |
| 1000–1399 | configurator 4.2 tarball (unmarked), 19 codes in 1000–1009, 1100–1104, 1200–1202, 1300 | async-primitives 4.1.0, released | async-primitives keeps the block (a). The configurator never released a code, so instead of a 400-code block with a constant offset it claims 2800–2899 under rule 3 and lays its codes out again by area (configurator ADR-011) |
| 7000–7299 | authenticator 4.1 drafts | template 4.0.0 | void: authenticator 4.2.0 left the block |
| 8400–8599 | cache 4.1.0 drafts | authenticator 4.2.0 | void: cache 4.1.0 moved to 8600–8699 |
| 9200–9399 | cli 4.0 | tenancy 4.1.0 | void: cli 4.1.0 left the block |
| 9000–9499 | orm up to 4.8.0 | console, i18n, tenancy, cli | void: orm 4.8.1 moved to 5200–5399 |
| 4290–4299 | early rate-limiter notes | none | void: rate-limiter 4.0.0 uses 8300–8399 |
