<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ActivityAction;
use App\Repositories\UserActivityLogRepository;

class ActivityLoggerService
{
    public function __construct(
        private readonly UserActivityLogRepository $repository
    ) {
    }

    public function log(
        ActivityAction $action,
        ?int $userId = null,
        ?array $metadata = null
    ): void {
        $this->repository->create(
            action: $action,
            userId: $userId,
            metadata: $metadata
        );
    }
}