<?php

namespace App\Models;

use JsonSerializable;

class Budget implements JsonSerializable
{
    public const WARNING_PERCENTAGE = 80;

    public int $id;
    public int $userId;
    public int $categoryId;
    public float $amount;
    public string $categoryName;
    public string $categoryColor;

    // money spent in this category in the chosen month
    public float $spent = 0.0;

    public static function fromRow(array $row): self
    {
        $budget = new self();
        $budget->id = (int) $row['id'];
        $budget->userId = (int) $row['user_id'];
        $budget->categoryId = (int) $row['category_id'];
        $budget->amount = (float) $row['amount'];
        $budget->categoryName = $row['category_name'];
        $budget->categoryColor = $row['category_color'];
        $budget->spent = (float) ($row['spent'] ?? 0);
        return $budget;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'category' => ['id' => $this->categoryId, 'name' => $this->categoryName, 'color' => $this->categoryColor],
            'amount' => $this->amount,
            'spent' => $this->spent,
            'remaining' => round($this->remaining(), 2),
            'percentage' => $this->percentage(),
            'status' => $this->status(),
        ];
    }

    public function percentage(): int
    {
        return (int) floor($this->spent / $this->amount * 100);
    }

    public function remaining(): float
    {
        return $this->amount - $this->spent;
    }

    /**
     * ok, warning (80% or more) or over (more than 100%)
     */
    public function status(): string
    {
        if ($this->spent > $this->amount) {
            return 'over';
        }
        if ($this->percentage() >= self::WARNING_PERCENTAGE) {
            return 'warning';
        }
        return 'ok';
    }
}
