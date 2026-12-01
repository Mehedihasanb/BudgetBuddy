<?php

namespace App\Repositories;

class CategoryRepository extends Repository
{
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
