<?php

declare(strict_types=1);

namespace Acme\Billing\Banking;

/**
 * Reads a bank statement exported as CSV: id;date;payer;amount;label, the
 * amount in euros with a comma (« 120,00 »). Each daily statement of the
 * bank repeats the transfers of the two days before.
 */
final class StatementReader
{
    /**
     * @return list<BankTransfer>
     */
    public function read(string $path): array
    {
        $handle = fopen($path, 'r');
        if (false === $handle) {
            throw new \RuntimeException(\sprintf('Cannot open %s.', $path));
        }
        $transfers = [];
        $header = true;
        while (false !== ($row = fgetcsv($handle, null, ';', '"', ''))) {
            if ($header) {
                $header = false;
                continue;
            }
            [$id, $date, $payer, $amount, $label] = $row;
            $transfers[] = new BankTransfer(
                $id,
                new \DateTimeImmutable($date),
                $payer,
                (int) round((float) str_replace(',', '.', $amount) * 100),
                $label,
            );
        }
        fclose($handle);

        return $transfers;
    }
}
