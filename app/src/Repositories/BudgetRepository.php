<?php

namespace App\Repositories;

use App\Models\Budget;

class BudgetRepository extends Repository
{
    private const SELECT_WITH_SPENDING =
        'SELECT b.*, c.name AS category_name, c.color AS category_color,
                COALESCE(SUM(t.amount), 0) AS spent
         FROM budgets b
         JOIN categories c ON c.id = b.category_id
         LEFT JOIN transactions t ON t.category_id = b.category_id
              AND t.type = \'expense\'
              AND t.transaction_date >= :start AND t.transaction_date < :end';

    /**
     * All budgets of a user with the amount spent in the given month (Y-m).
     */
    public function allWithSpending(int $userId, string $month): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_SPENDING . '
             WHERE b.user_id = :user_id
             GROUP BY b.id
             ORDER BY c.name'
        );
        $stmt->execute(array_merge(['user_id' => $userId], $this->monthRange($month)));

        return array_map([Budget::class, 'fromRow'], $stmt->fetchAll());
    }

    public function findForCategory(int $userId, int $categoryId, string $month): ?Budget
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_SPENDING . '
             WHERE b.user_id = :user_id AND b.category_id = :category_id
             GROUP BY b.id'
        );
        $stmt->execute(array_merge(
            ['user_id' => $userId, 'category_id' => $categoryId],
            $this->monthRange($month)
        ));
        $row = $stmt->fetch();

        return $row ? Budget::fromRow($row) : null;
    }

    public function findForUser(int $id, int $userId): ?Budget
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, c.name AS category_name, c.color AS category_color
             FROM budgets b JOIN categories c ON c.id = b.category_id
             WHERE b.id = :id AND b.user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? Budget::fromRow($row) : null;
    }

    /**
     * Creates the budget, or changes the amount when the category already has one.
     */
    public function save(int $userId, int $categoryId, float $amount): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO budgets (user_id, category_id, amount) VALUES (:user_id, :category_id, :amount)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount)'
        );
        $stmt->execute(['user_id' => $userId, 'category_id' => $categoryId, 'amount' => $amount]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM budgets WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    private function monthRange(string $month): array
    {
        $start = new \DateTime($month . '-01');
        return [
            'start' => $start->format('Y-m-d'),
            'end' => $start->modify('+1 month')->format('Y-m-d'),
        ];
    }
}
