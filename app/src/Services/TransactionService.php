<?php

namespace App\Services;

use App\Models\Transaction;
use App\Repositories\CategoryRepository;
use App\Repositories\TransactionRepository;

class TransactionService
{
    private TransactionRepository $transactions;
    private CategoryRepository $categories;

    public function __construct()
    {
        $this->transactions = new TransactionRepository();
        $this->categories = new CategoryRepository();
    }

    public function allForMonth(int $userId, string $month): array
    {
        return $this->transactions->allForMonth($userId, $month);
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
    public function validate(array $input, int $userId, ?array &$data = null): array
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
        if (!is_numeric($amount) || (float) $amount <= 0 || (float) $amount > 1000000) {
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

        $date = \DateTime::createFromFormat('Y-m-d', $input['date'] ?? '');
        if ($date === false || $date->format('Y-m-d') !== $input['date']) {
            $errors['date'] = 'Enter a valid date.';
        } else {
            $data['date'] = $input['date'];
        }

        return $errors;
    }

    public function create(int $userId, array $data): void
    {
        $this->transactions->create($userId, $data);
    }

    public function update(Transaction $transaction, array $data): void
    {
        $this->transactions->update($transaction->id, $transaction->userId, $data);
    }

    public function delete(Transaction $transaction): void
    {
        $this->transactions->delete($transaction->id, $transaction->userId);
    }
}
