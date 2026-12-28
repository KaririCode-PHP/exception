# KaririCode Exception

[![CI](https://github.com/KaririCode-PHP/exception/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/exception/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/exception)](https://packagist.org/packages/kariricode/exception)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformidade)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)

Classes-base para as famílias de exceção do kariricode/contract, com códigos registrados e mensagens seguras para log.

[English](README.md)

## Sumário

- [Visão geral](#visão-geral)
- [Requisitos](#requisitos)
- [Instalação](#instalação)
- [Uso](#uso)
- [Mensagens seguras](#mensagens-seguras)
- [Um tipo de captura para o componente inteiro](#um-tipo-de-captura-para-o-componente-inteiro)
- [Limites](#limites)
- [Erros](#erros)
- [Conformidade](#conformidade)
- [Compatibilidade](#compatibilidade)
- [Atualização](#atualização)
- [Desenvolvimento](#desenvolvimento)
- [Documentação](#documentação)
- [Segurança](#segurança)
- [Contribuição](#contribuição)
- [Histórico de mudanças](#histórico-de-mudanças)
- [Licença](#licença)

## Visão geral

A KaririCode Spec V4.3.3 §8.4 pede que cada componente lance as próprias exceções, cada uma implementando uma das seis famílias do `kariricode/contract`, com um código numérico de um bloco que pertence ao componente. Os componentes fizeram isso à mão, cada um de um jeito: qual classe SPL estender, como marcar a mensagem com o código, como manter o valor rejeitado fora dela, como garantir que os códigos fiquem dentro do bloco. E ninguém manteve os blocos separados: sete pares de componentes disputavam os mesmos códigos.

Este pacote faz a parte repetida uma vez só:

| Peça | O que você recebe |
|---|---|
| Bases por família | `ValidationException`, `NotFoundException`, `ConfigurationException`, `ProtocolException`, `ContainerException`, `RuntimeException` e, desde a 2.1.0, `UnauthenticatedException`, `PermissionDeniedException`, `ConflictException`, `ResourceExhaustedException`, `DeadlineExceededException`: cada uma estende a classe SPL que o contract sugere e implementa só aquela família |
| Classificação | `Category` e `Failure` (2.1.0): o que uma falha significa em qualquer borda de protocolo, o texto que quem chamou pode ler, o código, os erros por campo e a espera antes de repetir; uma classificação só para HTTP, gRPC, GraphQL, console e fila |
| Códigos | um enum com valores inteiros por componente (`ErrorCode`); o PHP recusa valores repetidos, e o `ErrorCodeTable` confere prefixo e bloco no seu teste de conformidade |
| Mensagens | `[IV_7250] The ledger store is unreachable.`, com caracteres de controle, separadores de linha e controles bidirecionais escapados e UTF-8 inválido substituído, para que nenhum valor forje uma linha de log |
| Registro | [`CODE-BLOCKS.md`](CODE-BLOCKS.md): o bloco de cada componente, conferido no CI e distribuído com o pacote |

Depende só do PHP 8.4 e do `kariricode/contract`, então qualquer componente pode usá-lo sem criar ciclo. O uso é opcional: implementar as famílias do contract nas suas próprias classes continua conforme.

## Requisitos

- PHP ^8.4
- [kariricode/contract](https://github.com/KaririCode-PHP/contract) ^2.14.1

## Instalação

```bash
composer require kariricode/exception:^3.0
```

Este branch prepara a versão 3.0.0. Use a restrição de instalação acima
após a publicação da release assinada; para avaliar o candidato, instale
as dependências fixadas no branch clonado.

## Uso

### Início rápido

Na raiz do projeto Composer, salve este programa completo como quickstart.php
e execute php quickstart.php. Ele declara um código, lança uma exceção de código
fixo e captura a família do contrato.

```php
<?php

declare(strict_types=1);

require_once 'vendor/autoload.php';

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException;

enum QuickstartCode: int implements ErrorCode
{
    case InvalidAmount = 7200;

    public static function prefix(): string
    {
        return 'IV';
    }

    public static function block(): CodeBlock
    {
        return new CodeBlock(7200, 7299);
    }
}

final class InvalidAmountException extends ValidationException
{
    private function __construct()
    {
        parent::__construct(
            errorCode: QuickstartCode::InvalidAmount,
            message: 'An invoice amount cannot be negative.',
        );
    }

    public static function belowZero(): self
    {
        return new self();
    }
}

try {
    throw InvalidAmountException::belowZero();
} catch (\KaririCode\Contract\Exception\Validation $failure) {
    assert($failure->getCode() === 7200);
    assert($failure->getMessage() === '[IV_7200] An invoice amount cannot be negative.');

    echo $failure->getMessage(), PHP_EOL;
}
```

A saída é [IV_7200] An invoice amount cannot be negative. O exemplo usa o
bloco reservado para documentação; em produção use o bloco registrado do
seu componente.


### Declare seus códigos

Reserve um bloco no [`CODE-BLOCKS.md`](CODE-BLOCKS.md) e liste os códigos num enum:

```php
use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

enum InvoiceCode: int implements ErrorCode
{
    case AmountBelowZero = 7200;
    case InvoiceMissing = 7210;
    case LedgerUnreachable = 7250;

    public static function prefix(): string
    {
        return 'IV';
    }

    public static function block(): CodeBlock
    {
        return new CodeBlock(7200, 7299);
    }
}
```

Os exemplos usam 7200–7299, o bloco que o registro reserva para documentação.

### Uma classe final por falha

Estenda a base da família certa e use um construtor privado que fixe o código, com criação por métodos nomeados. O texto diz qual regra foi quebrada e nunca repete o valor rejeitado (errata E-047). As mensagens ficam em inglês, como o resto do código.

```php
use KaririCode\Exception\NotFoundException;
use KaririCode\Exception\RuntimeException;
use KaririCode\Exception\ValidationException;

final class NegativeAmountException extends ValidationException
{
    private function __construct()
    {
        parent::__construct(InvoiceCode::AmountBelowZero, 'An invoice amount cannot be negative.');
    }

    public static function belowZero(): self
    {
        return new self();
    }
}

assert((new \ReflectionClass(NegativeAmountException::class))->getConstructor()->isPrivate());

final class InvoiceNotFoundException extends NotFoundException
{
    private function __construct()
    {
        parent::__construct(InvoiceCode::InvoiceMissing, 'No invoice has that number.');
    }

    public static function forNumber(): self
    {
        return new self();
    }
}

assert((new \ReflectionClass(InvoiceNotFoundException::class))->getConstructor()->isPrivate());

final class LedgerUnavailableException extends RuntimeException
{
    private function __construct(\Throwable $previous)
    {
        parent::__construct(InvoiceCode::LedgerUnreachable, 'The ledger store is unreachable.', $previous);
    }

    public static function unreachable(\Throwable $previous): self
    {
        return new self($previous);
    }
}

assert((new \ReflectionClass(LedgerUnavailableException::class))->getConstructor()->isPrivate());
```

O que uma delas carrega:

```php
$driverError = new \RuntimeException('Connection refused.');
$e = LedgerUnavailableException::unreachable($driverError);

assert($e->getMessage() === '[IV_7250] The ledger store is unreachable.');
assert($e->getCode() === 7250);
assert($e->errorCode === InvoiceCode::LedgerUnreachable);
assert($e->getPrevious() === $driverError);
```

### Capture por família na borda

A borda mapeia famílias, não componentes:

| Base | Pai SPL | Família do contract | HTTP |
|---|---|---|---|
| `ValidationException` | `\DomainException` | `Validation` | 422 |
| `NotFoundException` | `\OutOfBoundsException` | `NotFound` | 404 |
| `ConfigurationException` | `\InvalidArgumentException` | `Configuration` | 500 |
| `ProtocolException` | `\UnexpectedValueException` | `Protocol` | 400 |
| `ContainerException` | `\LogicException` | `ContainerFailure` | 500 |
| `RuntimeException` | `\RuntimeException` | `Runtime` | 503 (pode repetir) ou 500 |
| `UnauthenticatedException` | `\RuntimeException` | `Unauthenticated` | 401 |
| `PermissionDeniedException` | `\RuntimeException` | `PermissionDenied` | 403 |
| `ConflictException` | `\RuntimeException` | `Conflict` (sob `Runtime`) | 409 |
| `ResourceExhaustedException` | `\RuntimeException` | `ResourceExhausted` (sob `Runtime`) | 429 |
| `DeadlineExceededException` | `\RuntimeException` | `DeadlineExceeded` (sob `Runtime`) | 504 |

```php
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Validation;

/** @return array{status: int, detail: string} */
function respond(callable $handle): array
{
    try {
        return $handle();
    } catch (Validation) {
        return ['status' => 422, 'detail' => 'The request is invalid.'];
    } catch (NotFound) {
        return ['status' => 404, 'detail' => 'The resource does not exist.'];
    } catch (Runtime) {
        return ['status' => 503, 'detail' => 'Try again later.'];
    }
}

$response = respond(static fn (): array => throw InvoiceNotFoundException::forNumber());

assert($response['status'] === 404);
```

A mensagem vai para os logs com um ID de correlação; o usuário recebe um texto genérico (Spec V4.3.3 §23.6).

### Uma falha para todo protocolo

`Failure::of()` entrega à borda tudo o que ela codifica, seja qual for o protocolo ([ADR-005](docs/adr/ADR-005-failure-classification.md), [ADR-001 da Specification](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md)): a `Category`, o texto que quem chamou pode ler, o código do componente, os erros por campo e a espera antes de repetir. O pacote HTTP transforma isso em problem details, o pacote gRPC em status, o console em código de saída.

```php
use KaririCode\Exception\Category;
use KaririCode\Exception\Failure;

$missing = Failure::of(InvoiceNotFoundException::forNumber());

assert($missing->category === Category::NotFound);
assert($missing->message === 'No invoice has that number.');
assert($missing->code === 'IV_7210');

$down = Failure::of(LedgerUnavailableException::unreachable(new \RuntimeException('Connection refused.')));

assert($down->category === Category::Runtime);
assert($down->message === 'The service is temporarily unavailable; try again later.');
assert($down->code === null);
```

- Uma falha do servidor (`Runtime`, `DeadlineExceeded`, `Configuration`, `ContainerFailure` ou um Throwable sem família) nunca mostra a mensagem nem o código; a causa fica em `$failure->cause`, para os logs.
- Uma exceção que implementa `Contract\Exception\ClientSafe` mostra o `clientMessage()` no lugar do texto genérico, menos em `Runtime` e nas falhas do servidor.
- `Failure::invalid($validationResult)` lista todos os erros por campo; `Failure::rateLimited($decision)` guarda a espera de uma decisão que negou a chamada.
- Um Throwable com duas famílias falha fechado, e a exceção de um container PSR-11 é `ContainerFailure` mesmo quando também é `NotFound`.

### Confira a tabela na sua suíte de conformidade

Montar a tabela já é a conferência: ela lança EX_1500–EX_1504 na primeira regra quebrada.

```php
use KaririCode\Exception\ErrorCodeTable;

$table = new ErrorCodeTable(InvoiceCode::class);

assert($table->prefix === 'IV');
assert($table->block->contains(7250));
```

Num teste de conformidade do PHPUnit, a mesma construção vai dentro de um método de teste. O `ErrorCodeTable` confere que o enum tem valores inteiros, que o prefixo é uma letra maiúscula seguida de uma a três letras maiúsculas ou dígitos e que todo caso cai dentro de `block()`. Se o seu bloco está livre é assunto do registro: o `CODE-BLOCKS.md` vem no pacote, num formato de tabela estável, caso seus testes queiram lê-lo.

## Mensagens seguras

Toda base de família monta a mensagem pelo `CarriesErrorCode`:

- `[PREFIXO_código] texto`: dá para buscar com grep em todos os componentes.
- Controles C0 e C1, DEL, U+2028/U+2029 e os controles bidirecionais viram escapes (`\n`, `\u202e`): uma quebra de linha infiltrada não inicia uma linha de log forjada (CWE-117), e um override não inverte o que o operador lê.
- UTF-8 inválido vira U+FFFD, então codificadores de log em JSON nunca falham por causa de uma mensagem.
- `self::quote($name)` mostra um identificador como literal JSON de até 128 caracteres, para os nomes que ajudam o operador (um store, uma rota, um circuito):

```php
use KaririCode\Exception\NotFoundException;

final class StoreNotFoundException extends NotFoundException
{
    private function __construct(string $name)
    {
        parent::__construct(InvoiceCode::InvoiceMissing, sprintf('No store is registered as %s.', self::quote($name)));
    }

    public static function unknownStore(string $name): self
    {
        return new self($name);
    }
}

assert((new \ReflectionClass(StoreNotFoundException::class))->getConstructor()->isPrivate());

$e = StoreNotFoundException::unknownStore("ledger\n[ERROR] forged");

assert($e->getMessage() === '[IV_7210] No store is registered as "ledger\n[ERROR] forged".');
```

A quebra de linha chega ao log como os dois caracteres `\n`, então a linha `[ERROR]` forjada nunca começa. O que nenhum código faz por você: manter segredos, dados pessoais e valores rejeitados fora do texto. Essa regra continua com quem escreve (E-047).

## Um tipo de captura para o componente inteiro

Use uma interface marcadora; uma classe abstrata do componente adicionaria um terceiro nível de herança (Spec §18):

```php
use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Exception\ValidationException;

interface InvoiceException extends ExceptionInterface {}

final class NegativeAmountException extends ValidationException implements InvoiceException
{
    private function __construct()
    {
        parent::__construct(InvoiceCode::AmountBelowZero, 'An invoice amount cannot be negative.');
    }

    public static function belowZero(): self
    {
        return new self();
    }
}

assert((new \ReflectionClass(NegativeAmountException::class))->getConstructor()->isPrivate());

assert(NegativeAmountException::belowZero() instanceof InvoiceException);
```

Um componente que precise manter a própria classe raiz abstrata (que estende uma exceção SPL) pode usar o trait nela em vez de uma base. Declare o construtor e chame o do trait por um alias, como as bases fazem, para o Psalm ver `$errorCode` preenchido:

```php
use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Exception\CarriesErrorCode;
use KaririCode\Exception\ErrorCode;

abstract class InvoiceFailure extends \RuntimeException implements ExceptionInterface
{
    use CarriesErrorCode {
        CarriesErrorCode::__construct as private carry;
    }

    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        $this->carry($errorCode, $message, $previous);
    }
}

final class LedgerTimeoutException extends InvoiceFailure
{
    private function __construct()
    {
        parent::__construct(InvoiceCode::LedgerUnreachable, 'The ledger store timed out.');
    }

    public static function timedOut(): self
    {
        return new self();
    }
}

assert((new \ReflectionClass(LedgerTimeoutException::class))->getConstructor()->isPrivate());

assert(LedgerTimeoutException::timedOut()->getMessage() === '[IV_7250] The ledger store timed out.');
```

## Limites

- Não consegue manter segredos, dados pessoais ou valores rejeitados fora da mensagem: o texto é de quem escreve, e essa regra também (errata E-047, [SECURITY.md](SECURITY.md)).
- Não confere se um bloco está livre. O `ErrorCodeTable` confere um enum contra o próprio `block()`; sobreposições entre componentes aparecem no teste do registro sobre o [`CODE-BLOCKS.md`](CODE-BLOCKS.md) ([ADR-002](docs/adr/ADR-002-code-block-registry.md)).
- Não mapeia categorias para status HTTP, códigos gRPC ou códigos de saída, e não escreve resposta: cada pacote de protocolo codifica um `Failure`, como a [ADR-001 da Specification](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md) define.
- Uma exceção carrega um código, uma mensagem e uma exceção anterior, sem saco de contexto ([ADR-001](docs/adr/ADR-001-family-bases-over-the-contract.md)).
- Os enums de código têm valores inteiros: o `ErrorCodeTable` recusa um enum de strings (EX_1503), e uma exceção montada com um deles informa código 0 ([SPEC-001](docs/spec/SPEC-001-exception.md) §2.1).
- As mensagens não são traduzidas. São escritas para operadores; o que o usuário lê vem da borda.
- Não depende do `psr/container`: um container que implementa a PSR-11 acrescenta `Psr\Container\ContainerExceptionInterface` à própria subclasse de `ContainerException`, e `Category::of()` encontra essa interface pelo nome.

## Erros

As sete exceções estendem `ConfigurationException`: uma tabela de códigos quebrada, ou uma borda que monta uma falha a partir de algo que não é falha, é erro de configuração, encontrado pelos testes.

| Código | Exceção | Lançada quando |
|---|---|---|
| EX_1500 | `InvalidCodeBlockException` | um `CodeBlock` recebe limites invertidos ou fora de 1000–9999 |
| EX_1501 | `NotAnErrorCodeException` | a classe dada ao `ErrorCodeTable` não é um enum `ErrorCode` |
| EX_1502 | `InvalidErrorCodePrefixException` | o prefixo não tem o formato do registro |
| EX_1503 | `ErrorCodeNotIntBackedException` | o enum não tem valores inteiros |
| EX_1504 | `ErrorCodeOutsideBlockException` | um caso cai fora do bloco do próprio enum |
| EX_1505 | `ValidResultIsNoFailureException` | `Failure::invalid()` recebe um resultado válido |
| EX_1506 | `AllowedDecisionIsNoFailureException` | `Failure::rateLimited()` recebe uma decisão que permite a chamada |

## Conformidade

Esta revisão declara a KaririCode Specification 4.8.1, a ARFA 1.3 nível 1 e a ASVS 5.0 nível 1 (`composer.json`, `extra.kariricode`). O registro de qualidade da versão 3.0.0 é o [QD-V4103-COMPLIANCE](docs/quality/QD-V4103-COMPLIANCE.md); os registros de versões anteriores ficam em [docs/quality](docs/quality). A engenharia atual segue a [KaririCode Specification 4.10.3](https://github.com/KaririCode-PHP/specification/tree/f59288c5ddefe818ded1db41fed4fe1a9058468b) assinada. A adoção do DevKit correspondente não eleva a declaração verificada de 4.8.1; o registro de qualidade distingue as verificações medidas da publicação final.

| Padrão | Declarado no `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, nível 1 |
| OWASP ASVS | 5.0, nível 1 ([mapa de requisitos](SECURITY.md#asvs-50)) |
| Códigos de erro | EX 1500–1599 |

## Compatibilidade

Todo tipo público é `@api`: dentro de uma linha major, uma release não remove nem renomeia um tipo, um método público, uma propriedade pública, uma constante ou um caso de enum, e não muda uma assinatura de um jeito que quebre quem chama (Spec 4.5.0 §32.3). Os códigos EX_1500–EX_1506 fazem parte dessa promessa. Os textos das mensagens e as linhas do `CODE-BLOCKS.md` não fazem. A [ADR-004](docs/adr/ADR-004-compatibility-promise.md) registra a promessa e o que fica fora dela. A versão 3.0.0 torna privados os construtores das exceções concretas e substitui as duas classes com múltiplos códigos por uma classe por código. As bases e suas assinaturas permanecem inalteradas.

## Atualização

Para a migração de 2.x para 3.0 e o mapa de classes, consulte [UPGRADE.md](UPGRADE.md#upgrading-from-2x-to-30). A 2.0.0 substitui toda a API da 1.x (25 classes de domínio, `AbstractException`, `getContext()`); veja o [UPGRADE.md](UPGRADE.md). A 1.x continua instalável com `^1.2`.

## Desenvolvimento

O pacote não mantém ferramentas de QA no `require-dev`. O [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) instala as ferramentas fixadas no `devkit.php` em `.kcode/` (ignorado pelo git) e roda as configs deste repositório (`'root_configs' => true`).

Instale a [release admitida DevKit 1.14.0](https://github.com/KaririCode-PHP/devkit/releases/tag/v1.14.0) (PHP 8.4+), seguindo o [procedimento de verificação destinado ao consumidor](https://github.com/KaririCode-PHP/devkit/blob/8ab8b17bcc5dc1743bbe0b530f7453cef08c33a6/docs/RELEASES.md#consumer-verification). Utilize a tag assinada, o commit de origem, o digest do PHAR e o digest do atestado fixados no [CI](.github/workflows/ci.yml); a verificação da assinatura e do atestado de build é obrigatória antes da instalação. O [instalador](tools/ci/install-admitted-devkit.sh) do CI realiza essas verificações com um verificador independente fixado.

Na raiz do repositório:

```bash
composer install            # só o kariricode/contract
kcode init                  # instala o toolchain fixado em .kcode/
composer check              # estilo, PHPStan max, Psalm 1, complexidade, as duas suítes, mutação
kcode spec:check            # verifica a Specification 4.10.1 embutida; declaração verificada permanece 4.8.1
kcode docs:examples:run     # todos os exemplos PHP dos READMEs, de docs/ e dos docblocks
composer security           # auditoria do runtime e do toolchain, busca de segredos
composer sbom               # SBOM CycloneDX 1.5
```

Os exemplos rodam depois do [`tests/Documentation/prelude.php`](tests/Documentation/prelude.php), que carrega as classes de faturamento do README para os exemplos que as usam.

## Documentação

O [docs/README.md](docs/README.md) indexa a especificação, as quatro ADRs e os registros de qualidade. O [CODE-BLOCKS.md](CODE-BLOCKS.md) é o registro de blocos de códigos de erro do ecossistema.

## Segurança

Relate vulnerabilidades em particular, como descreve o
[SECURITY.md](SECURITY.md); não abra issue pública.

## Contribuição

Dúvidas e relatos de bugs vão para as
[issues do GitHub](https://github.com/KaririCode-PHP/exception/issues); pull
requests precisam passar em `composer check`, `kcode spec:check` e
`kcode docs:examples:run`.

## Histórico de mudanças

Veja o [CHANGELOG.md](CHANGELOG.md).

## Licença

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
