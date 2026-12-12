<?php

declare(strict_types=1);

namespace KaririCode\Exception\Tests\Fixture;

use KaririCode\Exception\PermissionDeniedException;

/** Fixture: a PermissionDenied failure. Example: `throw TenantSuspendedException::forBilling();` */
final class TenantSuspendedException extends PermissionDeniedException
{
    public static function forBilling(): self
    {
        return new self(InvoiceCode::TenantSuspended, 'The tenant is suspended and may not issue invoices.');
    }
}
