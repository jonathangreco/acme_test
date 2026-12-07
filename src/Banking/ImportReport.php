<?php

declare(strict_types=1);

namespace Acme\Billing\Banking;

use Acme\Billing\Invoice\Invoice;

final class ImportReport
{
    /** @var list<Invoice> invoices paid by a transfer */
    public array $paid = [];

    /** @var list<Invoice> subscription invoices made from a transfer */
    public array $created = [];

    /** @var list<BankTransfer> transfers matched with nothing */
    public array $unmatched = [];
}
