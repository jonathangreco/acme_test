<?php

declare(strict_types=1);

/*
 * The tests of ACME Facturation, without dependency: php tests/run.php
 */

use Acme\Billing\Banking\BankTransfer;
use Acme\Billing\Banking\BankTransferImporter;
use Acme\Billing\Invoice\Invoice;
use Acme\Billing\Invoice\InvoiceBook;
use Acme\Billing\Invoice\InvoiceLine;
use Acme\Billing\Invoice\OverdueChecker;
use Acme\Billing\Invoice\PaymentTerms;
use Acme\Billing\Invoice\VatCalculator;

require dirname(__DIR__) . '/src/autoload.php';

$tests = [];
$test = static function (string $name, callable $body) use (&$tests): void {
    $tests[$name] = $body;
};
$same = static function (mixed $expected, mixed $actual): void {
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf('expected %s, got %s', var_export($expected, true), var_export($actual, true)));
    }
};
$invoice = static fn(string $number, string $issuedOn, PaymentTerms $terms, int $unitPriceCents = 10000, int $vatRate = 2000): Invoice => new Invoice(
    $number,
    'Garage Dupuis',
    new DateTimeImmutable($issuedOn),
    $terms,
    [new InvoiceLine('Maintenance', 1, $unitPriceCents, $vatRate)],
);

$test('net 30 falls due 30 days after the issue', function () use ($invoice, $same): void {
    $same('2026-12-10', $invoice('FA-2026-0001', '2026-11-10', PaymentTerms::Net30)->dueDate()->format('Y-m-d'));
});

$test('end of month falls due on the last day of the month of issue', function () use ($invoice, $same): void {
    $same('2026-02-28', $invoice('FA-2026-0001', '2026-02-03', PaymentTerms::EndOfMonth)->dueDate()->format('Y-m-d'));
});

$test('30 days end of month falls due at the end of the next month', function () use ($invoice, $same): void {
    $same('2026-12-31', $invoice('FA-2026-0001', '2026-11-15', PaymentTerms::EndOfNextMonth)->dueDate()->format('Y-m-d'));
});

$test('the VAT at 20 % of a round amount', function () use ($invoice, $same): void {
    $same(2000, (new VatCalculator())->invoiceVatCents($invoice('FA-2026-0001', '2026-11-10', PaymentTerms::Net30)));
});

$test('the VAT at 5.5 % is rounded half-up (FA-2026-0001: 3 × 1999 = 5997 cents × 550 bp = 329.835 → 330 cents)', function () use ($same): void {
    $invoice = new Invoice(
        'FA-2026-0001',
        'Boulangerie Martin',
        new DateTimeImmutable('2026-01-31'),
        PaymentTerms::EndOfNextMonth,
        [
            new InvoiceLine('Farine bio T65, sac de 25 kg', 3, 1999, 550),
            new InvoiceLine('Livraison', 1, 1500, 2000),
        ]
    );
    // 5997 * 550 / 10000 = 329.835 → 330 (half-up)
    // 1500 * 2000 / 10000 = 300 (exact)
    // Total = 630 cents = 6.30 €
    $same(630, (new VatCalculator())->invoiceVatCents($invoice));
});

$test('an invoice is not overdue before its due date', function () use ($invoice, $same): void {
    $same(false, (new OverdueChecker())->isOverdue($invoice('FA-2026-0001', '2026-11-10', PaymentTerms::Net30), new DateTimeImmutable('2026-12-01')));
});

$test('an unpaid invoice is overdue after its due date', function () use ($invoice, $same): void {
    $same(true, (new OverdueChecker())->isOverdue($invoice('FA-2026-0001', '2026-11-10', PaymentTerms::Net30), new DateTimeImmutable('2026-12-15')));
});

$test('a transfer naming an invoice pays it', function () use ($invoice, $same): void {
    $book = new InvoiceBook();
    $book->add($invoice('FA-2026-0002', '2026-11-10', PaymentTerms::Net30));
    (new BankTransferImporter($book))->import([new BankTransfer('TRF-1', new DateTimeImmutable('2026-12-06'), 'Garage Dupuis', 12000, 'REGLEMENT FA-2026-0002')]);
    $same('2026-12-06', $book->byNumber('FA-2026-0002')?->paidOn()?->format('Y-m-d'));
});

$test('a subscription transfer makes a paid invoice', function () use ($same): void {
    $book = new InvoiceBook();
    $report = (new BankTransferImporter($book))->import([new BankTransfer('TRF-1', new DateTimeImmutable('2026-12-05'), 'Fleuriste Rose', 12000, 'ABONNEMENT DECEMBRE')]);
    $same(1, count($report->created));
    $same('FA-2026-0001', $report->created[0]->number);
    $same(true, $report->created[0]->isPaid());
});

$failures = 0;
foreach ($tests as $name => $body) {
    try {
        $body();
        echo "ok   {$name}\n";
    } catch (Throwable $failure) {
        ++$failures;
        echo "FAIL {$name}: {$failure->getMessage()}\n";
    }
}
echo sprintf("\n%d tests, %d failures\n", count($tests), $failures);
exit($failures > 0 ? 1 : 0);