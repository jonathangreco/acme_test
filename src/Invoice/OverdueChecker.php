<?php

declare(strict_types=1);

namespace Acme\Billing\Invoice;

/**
 * An invoice is overdue once its due date has passed without payment:
 * the customer may still pay on the due date itself.
 */
final class OverdueChecker
{
    public function isOverdue(Invoice $invoice, \DateTimeImmutable $today): bool
    {
        if ($invoice->isPaid()) {
            return false;
        }

        return $today->setTime(0, 0) >= $invoice->dueDate()->setTime(0, 0);
    }
}
