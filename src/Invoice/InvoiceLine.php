<?php

declare(strict_types=1);

namespace Acme\Billing\Invoice;

/**
 * One line of an invoice. Amounts are in cents, the VAT rate in basis
 * points (2000 = 20 %, 550 = 5,5 %).
 */
final readonly class InvoiceLine
{
    public function __construct(
        public string $description,
        public int $quantity,
        public int $unitPriceCents,
        public int $vatRateBasisPoints,
    ) {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('A line has a quantity of at least 1.');
        }
        if ($unitPriceCents < 0) {
            throw new \InvalidArgumentException('A unit price is never negative.');
        }
    }

    public function netCents(): int
    {
        return $this->quantity * $this->unitPriceCents;
    }
}
