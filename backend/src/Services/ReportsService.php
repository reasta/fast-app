<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Repositories\UserActivityLogRepository;
use DateTimeImmutable;
use DateTimeZone;

final class ReportsService
{
    public function __construct(
        private readonly UserActivityLogRepository $repository
    ) {
    }

    public function getDailyReport(array $filters): array
    {
        $timezone = new DateTimeZone(date_default_timezone_get());

        $today = new DateTimeImmutable('today', $timezone);

        $dateFrom = $filters['date_from'] ?? $today->modify('-29 days')->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? $today->format('Y-m-d');

        $dateFrom = $this->validateDate($dateFrom, 'date_from');
        $dateTo = $this->validateDate($dateTo, 'date_to');

        if ($dateFrom > $dateTo) {
            throw new ValidationException('Start date cannot be later than end date.');
        }

        $rows = $this->repository->getDailyReport($dateFrom, $dateTo);

        $report = [];

        $currentDate = new DateTimeImmutable($dateFrom, $timezone);
        $endDate = new DateTimeImmutable($dateTo, $timezone);

        while ($currentDate <= $endDate) {
            $date = $currentDate->format('Y-m-d');

            $report[$date] = [
                'date' => $date,
                'page_views_a' => 0,
                'page_views_b' => 0,
                'buy_cow_clicks' => 0,
                'download_clicks' => 0,
            ];

            $currentDate = $currentDate->modify('+1 day');
        }

        foreach ($rows as $row) {
            $date = $row['report_date'];

            if (isset($report[$date])) {
                $report[$date]['page_views_a'] = (int) $row['page_views_a'];
                $report[$date]['page_views_b'] = (int) $row['page_views_b'];
                $report[$date]['buy_cow_clicks'] = (int) $row['buy_cow_clicks'];
                $report[$date]['download_clicks'] = (int) $row['download_clicks'];
            }
        }

        return [
            'items' => array_values($report),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    private function validateDate(mixed $value, string $field): string
    {
        if (!is_string($value)) {
            throw new ValidationException("Invalid {$field}.");
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new ValidationException("Invalid {$field}.");
        }

        return $value;
    }
}