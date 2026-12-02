<?php

namespace App\Models;

class Category
{
    public int $id;
    public ?int $userId;
    public string $name;
    public string $type;
    public string $color;
    public int $transactionCount = 0;

    public static function fromRow(array $row): self
    {
        $category = new self();
        $category->id = (int) $row['id'];
        $category->userId = $row['user_id'] !== null ? (int) $row['user_id'] : null;
        $category->name = $row['name'];
        $category->type = $row['type'];
        $category->color = $row['color'];
        $category->transactionCount = (int) ($row['transaction_count'] ?? 0);
        return $category;
    }
}
