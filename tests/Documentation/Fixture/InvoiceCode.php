<?php

declare(strict_types=1);

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

/** Codes of the README's invoicing component, in the block the registry reserves for examples. */
enum InvoiceCode: int implements ErrorCode
{
    case AmountBelowZero = 7200;
    case InvoiceMissing = 7210;
    case TaxRateUnset = 7220;
    case MalformedPayload = 7230;
    case GatewayUnbuildable = 7240;
    case LedgerUnreachable = 7250;
    case SessionExpired = 7260;
    case TenantSuspended = 7265;
    case InvoiceChanged = 7270;
    case QuotaUsedUp = 7275;
    case LedgerTimedOut = 7280;

    #[\Override]
    public static function prefix(): string
    {
        return 'IV';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(7200, 7299);
    }
}
