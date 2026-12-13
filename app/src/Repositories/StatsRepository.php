<?php

namespace App\Repositories;

class StatsRepository extends Repository
{
    /**
     * Total expenses per category between two dates (the end date is not included).
     */
    public function expensesPerCategory(int $userId, string $start, string $end): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.name, c.color, SUM(t.amount) AS total
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.category_id
             WHERE t.user_id = :user_id AND t.type = \'expense\'
               AND t.transaction_date >= :start AND t.transaction_date < :end
             GROUP BY t.category_id, c.name, c.color
             ORDER BY total DESC'
        );
        $stmt->execute(['user_id' => $userId, 'start' => $start, 'end' => $end]);

        return $stmt->fetchAll();
    }

    /**
     * Total income and expenses per month. Months without transactions are not in the result.
     */
    public function totalsPerMonth(int $userId, string $start, string $end): array
    {
        $stmt = $this->db->prepare(
            'SELECT DATE_FORMAT(transaction_date, \'%Y-%m\') AS month, type, SUM(amount) AS total
             FROM transactions
             WHERE user_id = :user_id AND transaction_date >= :start AND transaction_date < :end
             GROUP BY month, type'
        );
        $stmt->execute(['user_id' => $userId, 'start' => $start, 'end' => $end]);

        return $stmt->fetchAll();
    }
}
