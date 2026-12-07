<?php

declare(strict_types=1);

namespace Acme\Billing\Invoice;

/**
 * When an invoice falls due, from its issue date.
 */
enum PaymentTerms: string
{
    /** 30 days after the issue date. */
    case Net30 = 'net30';

    /** The last day of the month of issue. */
    case EndOfMonth = 'end_of_month';

    /** « 30 jours fin de mois »: the last day of the month after the month of issue. */
    case EndOfNextMonth = 'end_of_next_month';

    public function dueDate(\DateTimeImmutable $issuedOn): \DateTimeImmutable
    {
        return match ($this) {
            self::Net30 => $issuedOn->modify('+30 days'),
            self::EndOfMonth => $issuedOn->modify('last day of this month'),
            self::EndOfNextMonth => $issuedOn->modify('+1 month')->modify('last day of this month'),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Net30 => '30 jours',
            self::EndOfMonth => 'Fin de mois',
            self::EndOfNextMonth => '30 jours fin de mois',
        };
    }
}
