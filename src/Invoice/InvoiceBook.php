<?php

declare(strict_types=1);

namespace Acme\Billing\Invoice;

/**
 * The invoices of ACME, in memory.
 */
final class InvoiceBook
{
    /** @var array<string, Invoice> */
    private array $invoices = [];

    public function add(Invoice $invoice): void
    {
        if (isset($this->invoices[$invoice->number])) {
            throw new \LogicException(\sprintf('Invoice %s already exists.', $invoice->number));
        }
        $this->invoices[$invoice->number] = $invoice;
    }

    public function byNumber(string $number): ?Invoice
    {
        return $this->invoices[$number] ?? null;
    }

    /**
     * @return list<Invoice>
     */
    public function all(): array
    {
        return array_values($this->invoices);
    }

    /**
     * FA-<year>-<4 digits>, following the last number of that year.
     */
    public function nextNumber(int $year): string
    {
        $last = 0;
        foreach ($this->invoices as $number => $invoice) {
            if (1 === preg_match('/^FA-' . $year . '-(\d{4})$/', $number, $matches)) {
                $last = max($last, (int) $matches[1]);
            }
        }

        return \sprintf('FA-%d-%04d', $year, $last + 1);
    }
}
