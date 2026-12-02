<?php

namespace App\Repositories;

use App\Models\Category;

class CategoryRepository extends Repository
{
    /**
     * All categories of a user, with the number of transactions in each.
     */
    public function allForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, COUNT(t.id) AS transaction_count
             FROM categories c
             LEFT JOIN transactions t ON t.category_id = c.id
             WHERE c.user_id = :user_id
             GROUP BY c.id
             ORDER BY c.type DESC, c.name'
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map([Category::class, 'fromRow'], $stmt->fetchAll());
    }

    /**
     * Finds a category, but only when it belongs to the given user.
     */
    public function findForUser(int $id, int $userId): ?Category
    {
        $stmt = $this->db->prepare('SELECT * FROM categories WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? Category::fromRow($row) : null;
    }

    public function nameExists(int $userId, string $name, string $type, ?int $ignoreId = null): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM categories
             WHERE user_id = :user_id AND name = :name AND type = :type AND id != :ignore_id'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $name,
            'type' => $type,
            'ignore_id' => $ignoreId ?? 0,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(int $userId, string $name, string $type, string $color): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categories (user_id, name, type, color) VALUES (:user_id, :name, :type, :color)'
        );
        $stmt->execute(['user_id' => $userId, 'name' => $name, 'type' => $type, 'color' => $color]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $userId, string $name, string $color): void
    {
        $stmt = $this->db->prepare(
            'UPDATE categories SET name = :name, color = :color WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId, 'name' => $name, 'color' => $color]);
    }

    /**
     * Transactions in this category keep existing, they become "Uncategorised".
     */
    public function delete(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    /**
     * Gives a new user their own copy of the default categories.
     */
    public function copyDefaultsToUser(int $userId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categories (user_id, name, type, color)
             SELECT :user_id, name, type, color FROM categories WHERE user_id IS NULL'
        );
        $stmt->execute(['user_id' => $userId]);
    }
}
