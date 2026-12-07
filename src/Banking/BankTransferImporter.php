<?php

declare(strict_types=1);

namespace Acme\Billing\Banking;

use Acme\Billing\Invoice\Invoice;
use Acme\Billing\Invoice\InvoiceBook;
use Acme\Billing\Invoice\InvoiceLine;
use Acme\Billing\Invoice\PaymentTerms;

/**
 * Matches the transfers of a statement with the invoices: a transfer whose
 * label names an invoice (« FA-2026-0042 ») pays it; a transfer without
 * invoice is a payment of the subscription, for which an invoice is made
 * and marked paid at once.
 */
final class BankTransferImporter
{
    /** VAT included price of the monthly subscription, in cents. */
    private const int SUBSCRIPTION_GROSS_CENTS = 12000;

    public function __construct(private readonly InvoiceBook $book) {}

    /**
     * @param list<BankTransfer> $transfers
     */
    public function import(array $transfers): ImportReport
    {
        $report = new ImportReport();
        foreach ($transfers as $transfer) {
            $number = self::invoiceNumberIn($transfer->label);
            if (null !== $number) {
                $invoice = $this->book->byNumber($number);
                if (null === $invoice) {
                    $report->unmatched[] = $transfer;
                } elseif (!$invoice->isPaid()) {
                    $invoice->markPaid($transfer->receivedOn);
                    $report->paid[] = $invoice;
                }
                continue;
            }
            if (self::SUBSCRIPTION_GROSS_CENTS !== $transfer->amountCents) {
                $report->unmatched[] = $transfer;
                continue;
            }
            $invoice = new Invoice(
                $this->book->nextNumber((int) $transfer->receivedOn->format('Y')),
                $transfer->payer,
                $transfer->receivedOn,
                PaymentTerms::EndOfMonth,
                [new InvoiceLine('Abonnement mensuel', 1, 10000, 2000)],
                $transfer->id,
            );
            $invoice->markPaid($transfer->receivedOn);
            $this->book->add($invoice);
            $report->created[] = $invoice;
        }

        return $report;
    }

    private static function invoiceNumberIn(string $label): ?string
    {
        return 1 === preg_match('/FA-\d{4}-\d{4}/', $label, $matches) ? $matches[0] : null;
    }
}
