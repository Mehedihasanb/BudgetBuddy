<?php

namespace App\Repositories;

use App\Models\Transaction;

class TransactionRepository extends Repository
{
    private const SELECT_WITH_CATEGORY =
        'SELECT t.*, c.name AS category_name, c.color AS category_color
         FROM transactions t
         LEFT JOIN categories c ON c.id = t.category_id';

    /**
     * All transactions of a user in one month (format Y-m), newest first.
     */
    public function allForMonth(int $userId, string $month): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_CATEGORY . '
             WHERE t.user_id = :user_id AND t.transaction_date >= :start AND t.transaction_date < :end
             ORDER BY t.transaction_date DESC, t.id DESC'
        );
        $start = new \DateTime($month . '-01');
        $stmt->execute([
            'user_id' => $userId,
            'start' => $start->format('Y-m-d'),
            'end' => $start->modify('+1 month')->format('Y-m-d'),
        ]);

        return array_map([Transaction::class, 'fromRow'], $stmt->fetchAll());
    }

    /**
     * Finds a transaction, but only when it belongs to the given user.
     */
    public function findForUser(int $id, int $userId): ?Transaction
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_CATEGORY . ' WHERE t.id = :id AND t.user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? Transaction::fromRow($row) : null;
    }

    public function create(int $userId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO transactions (user_id, category_id, type, amount, description, transaction_date)
             VALUES (:user_id, :category_id, :type, :amount, :description, :transaction_date)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'description' => $data['description'],
            'transaction_date' => $data['date'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Adds a transaction that was made from a recurring transaction.
     */
    public function createFromRecurring(int $userId, int $recurringId, array $data): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO transactions (user_id, category_id, recurring_id, type, amount, description, transaction_date)
             VALUES (:user_id, :category_id, :recurring_id, :type, :amount, :description, :transaction_date)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $data['category_id'],
            'recurring_id' => $recurringId,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'description' => $data['description'],
            'transaction_date' => $data['date'],
        ]);
    }

    public function update(int $id, int $userId, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE transactions
             SET category_id = :category_id, type = :type, amount = :amount,
                 description = :description, transaction_date = :transaction_date
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'description' => $data['description'],
            'transaction_date' => $data['date'],
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM transactions WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
