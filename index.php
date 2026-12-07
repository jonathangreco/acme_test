<?php

declare(strict_types=1);

use Acme\Billing\Banking\BankTransferImporter;
use Acme\Billing\Banking\StatementReader;
use Acme\Billing\DemoData;
use Acme\Billing\Invoice\OverdueChecker;
use Acme\Billing\Invoice\VatCalculator;

require __DIR__ . '/src/autoload.php';

// The demonstration runs on a fixed day: the import of the two last statements.
$today = new DateTimeImmutable('2026-12-08');
$book = DemoData::book(__DIR__ . '/data');
$importer = new BankTransferImporter($book);
$reader = new StatementReader();
$reports = [];
foreach (['2026-12-07', '2026-12-08'] as $day) {
    $reports[$day] = $importer->import($reader->read(__DIR__ . '/data/statement-' . $day . '.csv'));
}

$vat = new VatCalculator();
$overdue = new OverdueChecker();
$euros = static fn(int $cents): string => number_format($cents / 100, 2, ',', "\u{202F}") . "\u{00A0}€";
$e = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>ACME Facturation</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<h1>ACME Facturation</h1>
<p>Situation au <?= $today->format('d/m/Y') ?>.</p>

<h2>Relevés importés</h2>
<ul>
<?php foreach ($reports as $day => $report): ?>
    <li>Relevé du <?= $e(date('d/m/Y', strtotime($day))) ?> :
        <?= count($report->paid) ?> facture(s) réglée(s),
        <?= count($report->created) ?> facture(s) d'abonnement créée(s),
        <?= count($report->unmatched) ?> virement(s) non rapproché(s).</li>
<?php endforeach ?>
</ul>

<h2>Factures</h2>
<table>
    <thead>
    <tr><th>Numéro</th><th>Client</th><th>Émise le</th><th>Conditions</th><th>Échéance</th><th>HT</th><th>TVA</th><th>TTC</th><th>État</th></tr>
    </thead>
    <tbody>
    <?php foreach ($book->all() as $invoice):
        $invoiceVat = $vat->invoiceVatCents($invoice);
        $state = $invoice->isPaid()
            ? 'Réglée le ' . $invoice->paidOn()->format('d/m/Y')
            : ($overdue->isOverdue($invoice, $today) ? 'En retard' : 'À régler');
        ?>
        <tr>
            <td><?= $e($invoice->number) ?></td>
            <td><?= $e($invoice->customer) ?></td>
            <td><?= $invoice->issuedOn->format('d/m/Y') ?></td>
            <td><?= $e($invoice->terms->label()) ?></td>
            <td><?= $invoice->dueDate()->format('d/m/Y') ?></td>
            <td><?= $euros($invoice->netCents()) ?></td>
            <td><?= $euros($invoiceVat) ?></td>
            <td><?= $euros($invoice->netCents() + $invoiceVat) ?></td>
            <td><?= $e($state) ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
</body>
</html>
