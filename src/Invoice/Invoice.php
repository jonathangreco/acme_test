<?php

declare(strict_types=1);

namespace Acme\Billing\Invoice;

final class Invoice
{
    private ?\DateTimeImmutable $paidOn = null;

    /**
     * @param list<InvoiceLine> $lines
     * @param ?string $sourceTransferId the bank transfer the invoice was made from, if any
     */
    public function __construct(
        public readonly string $number,
        public readonly string $customer,
        public readonly \DateTimeImmutable $issuedOn,
        public readonly PaymentTerms $terms,
        public readonly array $lines,
        public readonly ?string $sourceTransferId = null,
    ) {
        if ([] === $lines) {
            throw new \InvalidArgumentException('An invoice has at least one line.');
        }
    }

    public function dueDate(): \DateTimeImmutable
    {
        return $this->terms->dueDate($this->issuedOn);
    }

    public function netCents(): int
    {
        return array_sum(array_map(static fn(InvoiceLine $line): int => $line->netCents(), $this->lines));
    }

    public function markPaid(\DateTimeImmutable $on): void
    {
        if (null !== $this->paidOn) {
            throw new \LogicException(\sprintf('Invoice %s is already paid.', $this->number));
        }
        $this->paidOn = $on;
    }

    public function paidOn(): ?\DateTimeImmutable
    {
        return $this->paidOn;
    }

    public function isPaid(): bool
    {
        return null !== $this->paidOn;
    }
}
