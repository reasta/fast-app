<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\ReportsService;

final class ReportsController
{
    public function __construct(
        private readonly ReportsService $reportsService
    ) {
    }

    public function index(Request $request): void
    {
        $filters = $request->getQueryParams();

        $report = $this->reportsService->getDailyReport($filters);

        Response::success(
            $report,
            'Report data retrieved.'
        )->send();
    }
}