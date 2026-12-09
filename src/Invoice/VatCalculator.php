<?php

declare(strict_types=1);

namespace Acme\Billing\Invoice;

/**
 * The VAT of an invoice: computed line by line, then summed, as the
 * accounting software of ACME does.
 */
final class VatCalculator
{
    public function lineVatCents(InvoiceLine $line): int
    {
        // Half-up rounding to the nearest cent: (netCents * rate + 5000) / 10000
        return (int)(($line->netCents() * $line->vatRateBasisPoints + 5000) / 10000);
    }

    public function invoiceVatCents(Invoice $invoice): int
    {
        $total = 0;
        foreach ($invoice->lines as $line) {
            $total += $this->lineVatCents($line);
        }

        return $total;
    }
}