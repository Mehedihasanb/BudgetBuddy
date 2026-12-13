<?php

namespace App\Controllers\Api;

use App\Services\StatsService;

/**
 * Numbers for the charts on the dashboard.
 */
class StatsApiController extends ApiController
{
    private StatsService $statsService;

    public function __construct()
    {
        parent::__construct();
        $this->statsService = new StatsService();
    }

    public function categories(): void
    {
        $month = $this->month();

        $this->json([
            'month' => $month,
            'categories' => $this->statsService->expensesPerCategory($this->userId, $month),
        ]);
    }

    /**
     * Income and expenses of the last 6 months, up to and including the given month.
     */
    public function monthly(): void
    {
        $this->json(['months' => $this->statsService->totalsPerMonth($this->userId, $this->month())]);
    }
}
