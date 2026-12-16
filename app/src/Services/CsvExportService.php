<?php

namespace App\Services;

use App\Models\Transaction;

/**
 * Writes transactions as a CSV file that opens directly in (Dutch) Excel.
 */
class CsvExportService
{
    private const SEPARATOR = ';';

    /**
     * @param Transaction[] $transactions
     * @param resource $output
     */
    public function write(array $transactions, $output): void
    {
        // the BOM tells Excel the file is UTF-8, otherwise € and é look broken
        fwrite($output, "\xEF\xBB\xBF");

        $this->row($output, ['Date', 'Description', 'Category', 'Type', 'Amount (EUR)', 'Recurring', 'Receipt']);
        foreach ($transactions as $transaction) {
            $this->row($output, [
                $transaction->date,
                $transaction->description,
                $transaction->categoryName ?? 'Uncategorised',
                $transaction->isIncome() ? 'Income' : 'Expense',
                number_format($transaction->amount, 2, ',', ''),
                $transaction->recurringId !== null ? 'Yes' : 'No',
                $transaction->receiptPath !== null ? 'Yes' : 'No',
            ]);
        }
    }

    public function fileName(array $filters): string
    {
        $from = $filters['from'] ?? 'start';
        $to = $filters['to'] ?? date('Y-m-d');
        return "budgetbuddy-transactions-{$from}-to-{$to}.csv";
    }

    private function row($output, array $cells): void
    {
        fputcsv($output, array_map([$this, 'safeCell'], $cells), self::SEPARATOR, '"', '');
    }

    /**
     * Excel runs a cell that starts with = + - or @ as a formula. A description like
     * "=HYPERLINK(...)" must stay text, so those cells get a ' in front.
     */
    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
