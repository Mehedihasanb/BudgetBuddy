<?php

namespace App\Models;

class RecurringTransaction
{
    public int $id;
    public int $userId;
    public ?int $categoryId;
    public string $type;
    public float $amount;
    public string $description;
    public int $dayOfMonth;
    public string $startDate;
    public ?string $lastGeneratedMonth;
    public bool $isActive;

    public ?string $categoryName = null;
    public ?string $categoryColor = null;

    public static function fromRow(array $row): self
    {
        $item = new self();
        $item->id = (int) $row['id'];
        $item->userId = (int) $row['user_id'];
        $item->categoryId = $row['category_id'] !== null ? (int) $row['category_id'] : null;
        $item->type = $row['type'];
        $item->amount = (float) $row['amount'];
        $item->description = $row['description'];
        $item->dayOfMonth = (int) $row['day_of_month'];
        $item->startDate = $row['start_date'];
        $item->lastGeneratedMonth = $row['last_generated_month'];
        $item->isActive = (bool) $row['is_active'];
        $item->categoryName = $row['category_name'] ?? null;
        $item->categoryColor = $row['category_color'] ?? null;
        return $item;
    }

    public function isIncome(): bool
    {
        return $this->type === 'income';
    }
}
