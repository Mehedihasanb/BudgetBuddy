<?php

namespace App\Services;

use App\Models\RecurringTransaction;
use App\Repositories\CategoryRepository;
use App\Repositories\RecurringRepository;
use App\Repositories\TransactionRepository;
use DateTime;

class RecurringService
{
    private RecurringRepository $recurring;
    private TransactionRepository $transactions;
    private CategoryRepository $categories;

    public function __construct()
    {
        $this->recurring = new RecurringRepository();
        $this->transactions = new TransactionRepository();
        $this->categories = new CategoryRepository();
    }

    public function allForUser(int $userId): array
    {
        return $this->recurring->allForUser($userId);
    }

    public function find(int $id, int $userId): ?RecurringTransaction
    {
        return $this->recurring->findForUser($id, $userId);
    }

    /**
     * Checks the form. Fills $data with clean values.
     */
    public function validate(array $input, int $userId, ?array &$data = null): array
    {
        $errors = [];
        $data = ['is_active' => !empty($input['is_active'])];

        $category = $this->categories->findForUser((int) ($input['category_id'] ?? 0), $userId);
        if ($category === null) {
            $errors['category_id'] = 'Choose a category.';
        } else {
            $data['category_id'] = $category->id;
            $data['type'] = $category->type;
        }

        $amount = str_replace(',', '.', trim($input['amount'] ?? ''));
        if (!is_numeric($amount) || (float) $amount < 0.01 || (float) $amount > 1000000) {
            $errors['amount'] = 'Enter an amount between 0,01 and 1.000.000.';
        } else {
            $data['amount'] = round((float) $amount, 2);
        }

        $description = trim($input['description'] ?? '');
        if ($description === '' || strlen($description) > 255) {
            $errors['description'] = 'Enter a description (max 255 characters).';
        } else {
            $data['description'] = $description;
        }

        $day = filter_var($input['day_of_month'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 31],
        ]);
        if ($day === false) {
            $errors['day_of_month'] = 'Enter a day between 1 and 31.';
        } else {
            $data['day_of_month'] = $day;
        }

        $start = DateTime::createFromFormat('Y-m-d', $input['start_date'] ?? '');
        if ($start === false || $start->format('Y-m-d') !== $input['start_date']) {
            $errors['start_date'] = 'Enter a valid start date.';
        } else {
            $data['start_date'] = $input['start_date'];
        }

        return $errors;
    }

    public function create(int $userId, array $data): void
    {
        $this->recurring->create($userId, $data);
        $this->generateForUser($userId);
    }

    public function update(RecurringTransaction $item, array $data): void
    {
        $this->recurring->update($item->id, $item->userId, $data);
        $this->generateForUser($item->userId);
    }

    public function delete(RecurringTransaction $item): void
    {
        $this->recurring->delete($item->id, $item->userId);
    }

    /**
     * Adds the transactions of all active recurring items that are due, up to today.
     * Every month is only done once (last_generated_month), so running this often is safe.
     * Returns how many transactions were added.
     */
    public function generateForUser(int $userId): int
    {
        $today = date('Y-m-d');
        $added = 0;

        foreach ($this->recurring->activeForUser($userId) as $item) {
            $this->recurring->beginTransaction();
            try {
                // lock the row, so two requests at the same time can't add the same month twice
                $item->lastGeneratedMonth = $this->recurring->lockLastGeneratedMonth($item->id);
                $month = $this->firstMonthToCheck($item);

                while ($month->format('Y-m-d') <= $today) {
                    $date = $this->dateInMonth($month, $item->dayOfMonth);

                    // not due yet this month, try again later
                    if ($date > $today) {
                        break;
                    }

                    // only add it when the date is on or after the start date
                    if ($date >= $item->startDate) {
                        $this->transactions->createFromRecurring($userId, $item->id, [
                            'category_id' => $item->categoryId,
                            'type' => $item->type,
                            'amount' => $item->amount,
                            'description' => $item->description,
                            'date' => $date,
                        ]);
                        $added++;
                    }

                    $this->recurring->setLastGeneratedMonth($item->id, $month->format('Y-m'));
                    $month->modify('+1 month');
                }
                $this->recurring->commit();
            } catch (\Throwable $e) {
                $this->recurring->rollBack();
                throw $e;
            }
        }

        return $added;
    }

    /**
     * The month after the last one that was done, or the start month for a new item.
     */
    private function firstMonthToCheck(RecurringTransaction $item): DateTime
    {
        $startMonth = new DateTime(substr($item->startDate, 0, 7) . '-01');

        if ($item->lastGeneratedMonth === null) {
            return $startMonth;
        }

        $next = (new DateTime($item->lastGeneratedMonth . '-01'))->modify('+1 month');
        return $next > $startMonth ? $next : $startMonth;
    }

    /**
     * The date for a day in a month. Day 31 in a month with 30 days becomes the 30th.
     */
    private function dateInMonth(DateTime $month, int $day): string
    {
        $lastDay = (int) $month->format('t');
        return $month->format('Y-m-') . str_pad((string) min($day, $lastDay), 2, '0', STR_PAD_LEFT);
    }
}
