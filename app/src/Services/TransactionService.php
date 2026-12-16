<?php

namespace App\Services;

use App\Models\Transaction;
use App\Repositories\CategoryRepository;
use App\Repositories\TransactionRepository;

class TransactionService
{
    private TransactionRepository $transactions;
    private CategoryRepository $categories;
    private ReceiptService $receipts;

    public function __construct()
    {
        $this->transactions = new TransactionRepository();
        $this->categories = new CategoryRepository();
        $this->receipts = new ReceiptService();
    }

    public function allForMonth(int $userId, string $month): array
    {
        return $this->transactions->search($userId, [
            'from' => $month . '-01',
            'to' => date('Y-m-t', strtotime($month . '-01')),
        ]);
    }

    public function search(int $userId, array $filters): array
    {
        return $this->transactions->search($userId, $filters);
    }

    /**
     * Checks the search filters. Empty filters are skipped, $filters gets the clean values.
     */
    public function validateFilters(array $input, array &$filters): array
    {
        $errors = [];
        $filters = [];
        $input = array_filter(array_map('trim', $input), fn(string $value) => $value !== '');

        if (isset($input['q'])) {
            $filters['q'] = $input['q'];
        }

        foreach (['from', 'to'] as $field) {
            if (!isset($input[$field])) {
                continue;
            }
            if ($this->isDate($input[$field])) {
                $filters[$field] = $input[$field];
            } else {
                $errors[$field] = 'Enter a valid date.';
            }
        }
        if (isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to']) {
            $errors['to'] = 'The end date is before the start date.';
        }

        if (isset($input['category_id'])) {
            if ($input['category_id'] === 'none') {
                $filters['uncategorised'] = true;
            } elseif (ctype_digit($input['category_id'])) {
                $filters['category_id'] = (int) $input['category_id'];
            } else {
                $errors['category_id'] = 'Choose a valid category.';
            }
        }

        if (isset($input['type'])) {
            if (in_array($input['type'], ['income', 'expense'], true)) {
                $filters['type'] = $input['type'];
            } else {
                $errors['type'] = 'Choose income or expense.';
            }
        }

        foreach (['min', 'max'] as $field) {
            if (!isset($input[$field])) {
                continue;
            }
            $amount = str_replace(',', '.', $input[$field]);
            if (is_numeric($amount) && (float) $amount >= 0) {
                $filters[$field] = (float) $amount;
            } else {
                $errors[$field] = 'Enter a valid amount.';
            }
        }
        if (isset($filters['min'], $filters['max']) && $filters['min'] > $filters['max']) {
            $errors['max'] = 'The maximum is lower than the minimum.';
        }

        return $errors;
    }

    public function find(int $id, int $userId): ?Transaction
    {
        return $this->transactions->findForUser($id, $userId);
    }

    /**
     * Adds up income and expenses of a list of transactions.
     */
    public function totals(array $transactions): array
    {
        $totals = ['income' => 0.0, 'expense' => 0.0];
        foreach ($transactions as $transaction) {
            $totals[$transaction->type] += $transaction->amount;
        }
        $totals['balance'] = $totals['income'] - $totals['expense'];
        return $totals;
    }

    /**
     * Checks the transaction form. Returns errors per field, and fills $data with clean values.
     */
    public function validate(array $input, int $userId, array &$data): array
    {
        $errors = [];
        $data = [];

        $category = $this->categories->findForUser((int) ($input['category_id'] ?? 0), $userId);
        if ($category === null) {
            $errors['category_id'] = 'Choose a category.';
        } else {
            $data['category_id'] = $category->id;
            // the type of a transaction always follows its category
            $data['type'] = $category->type;
        }

        // accept both 12.50 and 12,50
        $amount = str_replace(',', '.', trim($input['amount'] ?? ''));
        if (!is_numeric($amount) || (float) $amount < 0.01 || (float) $amount > 1000000) {
            $errors['amount'] = 'Enter an amount between 0,01 and 1.000.000.';
        } else {
            $data['amount'] = round((float) $amount, 2);
        }

        $description = trim($input['description'] ?? '');
        if ($description === '' || strlen($description) > 255) {
            $errors['description'] = 'Enter a description (max 255 characters).';
        } else {
            $data['description'] = $description;
        }

        if (!$this->isDate($input['date'] ?? '')) {
            $errors['date'] = 'Enter a valid date.';
        } else {
            $data['date'] = $input['date'];
        }

        return $errors;
    }

    /**
     * Checks the uploaded receipt ($_FILES entry). Returns an error message or null.
     */
    public function validateReceipt(?array $file): ?string
    {
        return $this->receipts->validate($file);
    }

    /**
     * Adds a transaction, with the receipt when one was uploaded. Returns the new id.
     */
    public function create(int $userId, array $data, ?array $receipt = null): int
    {
        if ($this->receipts->hasUpload($receipt)) {
            $data['receipt_path'] = $this->receipts->store($receipt);
        }

        try {
            return $this->transactions->create($userId, $data);
        } catch (\Throwable $e) {
            // no transaction was saved, so the file would never be used
            $this->receipts->delete($data['receipt_path'] ?? null);
            throw $e;
        }
    }

    /**
     * Saves the changes. A new upload replaces the old receipt, $removeReceipt deletes it.
     */
    public function update(Transaction $transaction, array $data, ?array $receipt = null, bool $removeReceipt = false): void
    {
        $this->transactions->update($transaction->id, $transaction->userId, $data);

        $newReceipt = $this->receipts->hasUpload($receipt) ? $this->receipts->store($receipt) : null;
        if ($newReceipt !== null || $removeReceipt) {
            $this->transactions->setReceipt($transaction->id, $transaction->userId, $newReceipt);
            $this->receipts->delete($transaction->receiptPath);
        }
    }

    public function delete(Transaction $transaction): void
    {
        $this->transactions->delete($transaction->id, $transaction->userId);
        $this->receipts->delete($transaction->receiptPath);
    }

    /**
     * Path of the receipt file of a transaction, or null when it has none.
     */
    public function receiptPath(Transaction $transaction): ?string
    {
        return $transaction->receiptPath === null ? null : $this->receipts->path($transaction->receiptPath);
    }

    public function receiptType(string $path): string
    {
        return $this->receipts->mimeType($path);
    }

    private function isDate(string $value): bool
    {
        // checks the format first, checkdate() refuses dates like 31 February
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
