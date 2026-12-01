<?php

/**
 * Fills an empty database with default categories, an admin and a test user.
 * Login details for both accounts are below and in the README.
 */
class Seeder
{
    private PDO $db;

    private array $defaultCategories = [
        ['Salary', 'income', '#198754'],
        ['Gifts', 'income', '#20c997'],
        ['Other income', 'income', '#0dcaf0'],
        ['Groceries', 'expense', '#fd7e14'],
        ['Rent', 'expense', '#dc3545'],
        ['Transport', 'expense', '#0d6efd'],
        ['Eating out', 'expense', '#ffc107'],
        ['Entertainment', 'expense', '#6f42c1'],
        ['Health', 'expense', '#d63384'],
        ['Shopping', 'expense', '#6610f2'],
        ['Other', 'expense', '#6c757d'],
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function run(): bool
    {
        $userCount = (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($userCount > 0) {
            return false;
        }

        $this->db->beginTransaction();

        $this->insertDefaultCategories();

        $this->createUser('Admin', 'admin@budgetbuddy.test', 'Admin123!', 'admin');
        $userId = $this->createUser('Test User', 'user@budgetbuddy.test', 'User123!', 'user');

        $categories = $this->copyDefaultCategories($userId);
        $this->insertExampleData($userId, $categories);

        $this->db->commit();
        return true;
    }

    private function insertDefaultCategories(): void
    {
        $stmt = $this->db->prepare('INSERT INTO categories (user_id, name, type, color) VALUES (NULL, ?, ?, ?)');
        foreach ($this->defaultCategories as $category) {
            $stmt->execute($category);
        }
    }

    private function createUser(string $name, string $email, string $password, string $role): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Gives the user their own copy of the default categories.
     * Returns an array of category name => id.
     */
    private function copyDefaultCategories(int $userId): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categories (user_id, name, type, color)
             SELECT ?, name, type, color FROM categories WHERE user_id IS NULL'
        );
        $stmt->execute([$userId]);

        $stmt = $this->db->prepare('SELECT name, id FROM categories WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    private function insertExampleData(int $userId, array $categories): void
    {
        $thisMonth = new DateTime('first day of this month');
        $lastMonth = new DateTime('first day of last month');
        $twoMonthsAgo = new DateTime('first day of -2 months');

        // rent as a recurring expense on the 1st of every month
        $stmt = $this->db->prepare(
            'INSERT INTO recurring_transactions
                (user_id, category_id, type, amount, description, day_of_month, start_date, last_generated_month)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId, $categories['Rent'], 'expense', 750.00, 'Rent', 1,
            $twoMonthsAgo->format('Y-m-d'), $thisMonth->format('Y-m'),
        ]);
        $rentId = (int) $this->db->lastInsertId();

        $transactions = [
            ['Salary', 'income', 2100.00, 'Salary', 25],
            ['Rent', 'expense', 750.00, 'Rent', 1],
            ['Groceries', 'expense', 64.35, 'Albert Heijn', 3],
            ['Groceries', 'expense', 41.20, 'Lidl', 10],
            ['Transport', 'expense', 45.00, 'NS train ticket', 6],
            ['Eating out', 'expense', 23.50, 'Pizza with friends', 12],
            ['Entertainment', 'expense', 12.99, 'Spotify', 15],
            ['Shopping', 'expense', 59.95, 'New shoes', 18],
            ['Health', 'expense', 9.80, 'Pharmacy', 20],
        ];

        $stmt = $this->db->prepare(
            'INSERT INTO transactions (user_id, category_id, recurring_id, type, amount, description, transaction_date)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ([$twoMonthsAgo, $lastMonth, $thisMonth] as $month) {
            foreach ($transactions as [$category, $type, $amount, $description, $day]) {
                $date = (clone $month)->setDate((int) $month->format('Y'), (int) $month->format('m'), $day);

                // don't create transactions in the future
                if ($date->format('Y-m-d') > date('Y-m-d')) {
                    continue;
                }

                $recurringId = $category === 'Rent' ? $rentId : null;
                $stmt->execute([
                    $userId, $categories[$category], $recurringId, $type, $amount, $description, $date->format('Y-m-d'),
                ]);
            }
        }

        $budgets = ['Groceries' => 250.00, 'Eating out' => 100.00, 'Entertainment' => 50.00, 'Shopping' => 75.00];
        $stmt = $this->db->prepare('INSERT INTO budgets (user_id, category_id, amount) VALUES (?, ?, ?)');
        foreach ($budgets as $category => $amount) {
            $stmt->execute([$userId, $categories[$category], $amount]);
        }
    }
}
