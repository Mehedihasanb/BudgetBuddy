<?php

namespace App\Models;

use App\Core\View;
use JsonSerializable;

class Transaction implements JsonSerializable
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

    /**
     * What the API returns for a transaction.
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => $this->amount,
            'description' => $this->description,
            'date' => $this->date,
            'is_recurring' => $this->recurringId !== null,
            'receipt_url' => $this->receiptPath !== null ? "/transactions/{$this->id}/receipt" : null,
            'category' => $this->categoryId === null ? null : [
                'id' => $this->categoryId,
                'name' => $this->categoryName,
                'color' => $this->categoryColor,
                'text_color' => View::textColorFor($this->categoryColor),
            ],
        ];
    }

    public function isIncome(): bool
    {
        return $this->type === 'income';
    }
}
