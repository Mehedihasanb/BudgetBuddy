<?php

namespace App\Models;

class Transaction
{
    public int $id;
    public int $userId;
    public ?int $categoryId;
    public ?int $recurringId;
    public string $type;
    public float $amount;
    public string $description;
    public string $date;
    public ?string $receiptPath;

    // filled when the category is joined in the query
    public ?string $categoryName = null;
    public ?string $categoryColor = null;

    public static function fromRow(array $row): self
    {
        $transaction = new self();
        $transaction->id = (int) $row['id'];
        $transaction->userId = (int) $row['user_id'];
        $transaction->categoryId = $row['category_id'] !== null ? (int) $row['category_id'] : null;
        $transaction->recurringId = $row['recurring_id'] !== null ? (int) $row['recurring_id'] : null;
        $transaction->type = $row['type'];
        $transaction->amount = (float) $row['amount'];
        $transaction->description = $row['description'];
        $transaction->date = $row['transaction_date'];
        $transaction->receiptPath = $row['receipt_path'];
        $transaction->categoryName = $row['category_name'] ?? null;
        $transaction->categoryColor = $row['category_color'] ?? null;
        return $transaction;
    }

    public function isIncome(): bool
    {
        return $this->type === 'income';
    }
}
