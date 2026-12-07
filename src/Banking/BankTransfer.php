<?php

declare(strict_types=1);

namespace Acme\Billing\Banking;

/**
 * One incoming transfer of a bank statement. Its id is the bank's own and
 * never changes from one statement to the next.
 */
final readonly class BankTransfer
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $receivedOn,
        public string $payer,
        public int $amountCents,
        public string $label,
    ) {}
}
