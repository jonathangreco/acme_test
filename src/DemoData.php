<?php

declare(strict_types=1);

namespace Acme\Billing;

use Acme\Billing\Invoice\Invoice;
use Acme\Billing\Invoice\InvoiceBook;
use Acme\Billing\Invoice\InvoiceLine;
use Acme\Billing\Invoice\PaymentTerms;

/**
 * The invoices of data/invoices.json, loaded in a fresh book.
 */
final class DemoData
{
    public static function book(string $dataDir): InvoiceBook
    {
        $rows = json_decode((string) file_get_contents($dataDir . '/invoices.json'), true, flags: \JSON_THROW_ON_ERROR);
        $book = new InvoiceBook();
        foreach ($rows as $row) {
            $book->add(new Invoice(
                $row['number'],
                $row['customer'],
                new \DateTimeImmutable($row['issued_on']),
                PaymentTerms::from($row['terms']),
                array_map(
                    static fn(array $line): InvoiceLine => new InvoiceLine(
                        $line['description'],
                        $line['quantity'],
                        $line['unit_price_cents'],
                        $line['vat_rate_basis_points'],
                    ),
                    $row['lines'],
                ),
            ));
        }

        return $book;
    }
}
