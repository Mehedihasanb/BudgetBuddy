<?php

namespace App\Services;

use App\Repositories\StatsRepository;
use DateTime;

class StatsService
{
    private const MONTHS_IN_CHART = 6;

    private StatsRepository $stats;

    public function __construct()
    {
        $this->stats = new StatsRepository();
    }

    public function expensesPerCategory(int $userId, string $month): array
    {
        $start = new DateTime($month . '-01');
        $end = (clone $start)->modify('+1 month');
        $rows = $this->stats->expensesPerCategory($userId, $start->format('Y-m-d'), $end->format('Y-m-d'));

        return array_map(fn(array $row) => [
            'name' => $row['name'] ?? 'Uncategorised',
            'color' => $row['color'] ?? '#6c757d',
            'total' => (float) $row['total'],
        ], $rows);
    }

    public function totalsPerMonth(int $userId, string $lastMonth): array
    {
        $end = (new DateTime($lastMonth . '-01'))->modify('+1 month');
        $start = (clone $end)->modify('-' . self::MONTHS_IN_CHART . ' months');

        // start with 0 for every month, so empty months are in the chart too
        $months = [];
        for ($month = clone $start; $month < $end; $month->modify('+1 month')) {
            $months[$month->format('Y-m')] = ['month' => $month->format('Y-m'), 'income' => 0.0, 'expense' => 0.0];
        }

        $rows = $this->stats->totalsPerMonth($userId, $start->format('Y-m-d'), $end->format('Y-m-d'));
        foreach ($rows as $row) {
            $months[$row['month']][$row['type']] = (float) $row['total'];
        }

        return array_values($months);
    }
}
