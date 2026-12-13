<?php

namespace App\Controllers\Api;

use App\Services\BudgetService;

class BudgetApiController extends ApiController
{
    public function index(): void
    {
        $month = $this->month();

        $this->json([
            'month' => $month,
            'budgets' => (new BudgetService())->allWithSpending($this->userId, $month),
        ]);
    }
}
