<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\StatisticsService;
use App\Services\ActivityLoggerService;
use App\Enums\ActivityAction;

final class StatisticsController
{
    public function __construct(
        private readonly StatisticsService $statisticsService,
        private readonly ActivityLoggerService $activityLogger

    ) {}

    public function index(Request $request): void
    {
        $filters = $request->getQueryParams();

        if (($filters['track_view'] ?? null) === '1') {
            $user = $request->getAttribute('user');

            $this->activityLogger->log(
                action: ActivityAction::VIEW_PAGE,
                userId: $user->id,
                metadata: [
                    'page' => 'statistics'
                ]
            );

            unset($filters['track_view']);
        }

        $result = $this->statisticsService->getActivities($filters);

        Response::success(
            data: $result,
            message: 'Activities retrieved.'
        )->send();
    }
}
