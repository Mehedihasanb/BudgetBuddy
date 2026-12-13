<?php

namespace App\Repositories;

use App\Models\RecurringTransaction;

class RecurringRepository extends Repository
{
    private const SELECT_WITH_CATEGORY =
        'SELECT r.*, c.name AS category_name, c.color AS category_color
         FROM recurring_transactions r
         LEFT JOIN categories c ON c.id = r.category_id';

    public function allForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_CATEGORY . ' WHERE r.user_id = :user_id ORDER BY r.is_active DESC, r.day_of_month'
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map([RecurringTransaction::class, 'fromRow'], $stmt->fetchAll());
    }

    public function activeForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_CATEGORY . ' WHERE r.user_id = :user_id AND r.is_active = 1'
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map([RecurringTransaction::class, 'fromRow'], $stmt->fetchAll());
    }

    public function findForUser(int $id, int $userId): ?RecurringTransaction
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_CATEGORY . ' WHERE r.id = :id AND r.user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? RecurringTransaction::fromRow($row) : null;
    }

    public function create(int $userId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO recurring_transactions
                (user_id, category_id, type, amount, description, day_of_month, start_date, is_active)
             VALUES (:user_id, :category_id, :type, :amount, :description, :day_of_month, :start_date, :is_active)'
        );
        $stmt->execute(array_merge(['user_id' => $userId], $this->params($data)));

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE recurring_transactions
             SET category_id = :category_id, type = :type, amount = :amount, description = :description,
                 day_of_month = :day_of_month, start_date = :start_date, is_active = :is_active
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(array_merge(['id' => $id, 'user_id' => $userId], $this->params($data)));
    }

    /**
     * Reads the last generated month and locks the row until the database transaction ends.
     */
    public function lockLastGeneratedMonth(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT last_generated_month FROM recurring_transactions WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() ?: null;
    }

    public function setLastGeneratedMonth(int $id, string $month): void
    {
        $stmt = $this->db->prepare('UPDATE recurring_transactions SET last_generated_month = :month WHERE id = :id');
        $stmt->execute(['id' => $id, 'month' => $month]);
    }

    /**
     * The transactions that were already made from it stay, they just lose the link.
     */
    public function delete(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM recurring_transactions WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function beginTransaction(): void
    {
        $this->db->beginTransaction();
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function rollBack(): void
    {
        $this->db->rollBack();
    }

    private function params(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'description' => $data['description'],
            'day_of_month' => $data['day_of_month'],
            'start_date' => $data['start_date'],
            'is_active' => $data['is_active'] ? 1 : 0,
        ];
    }
}
