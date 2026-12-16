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
     * Transactions of a user that match the filters, newest first.
     * Every filter is optional: from, to, q, category_id, type, min and max.
     */
    public function search(int $userId, array $filters): array
    {
        $where = ['t.user_id = :user_id'];
        $params = ['user_id' => $userId];

        $conditions = [
            'from' => 't.transaction_date >= :from',
            'to' => 't.transaction_date <= :to',
            'category_id' => 't.category_id = :category_id',
            'type' => 't.type = :type',
            'min' => 't.amount >= :min',
            'max' => 't.amount <= :max',
        ];
        foreach ($conditions as $filter => $condition) {
            if (isset($filters[$filter])) {
                $where[] = $condition;
                $params[$filter] = $filters[$filter];
            }
        }

        if (!empty($filters['uncategorised'])) {
            $where[] = 't.category_id IS NULL';
        }

        if (isset($filters['q'])) {
            $where[] = 't.description LIKE :q';
            // % and _ have a special meaning in LIKE, here they are normal text
            $params['q'] = '%' . addcslashes($filters['q'], '%_\\') . '%';
        }

        $stmt = $this->db->prepare(
            self::SELECT_WITH_CATEGORY . '
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY t.transaction_date DESC, t.id DESC'
        );
        $stmt->execute($params);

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
            'INSERT INTO transactions (user_id, category_id, type, amount, description, transaction_date, receipt_path)
             VALUES (:user_id, :category_id, :type, :amount, :description, :transaction_date, :receipt_path)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'description' => $data['description'],
            'transaction_date' => $data['date'],
            'receipt_path' => $data['receipt_path'] ?? null,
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

    public function setReceipt(int $id, int $userId, ?string $receiptPath): void
    {
        $stmt = $this->db->prepare('UPDATE transactions SET receipt_path = :receipt_path WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId, 'receipt_path' => $receiptPath]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM transactions WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
