<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ActivityAction;
use App\Exceptions\ValidationException;
use App\Repositories\UserActivityLogRepository;
use DateTimeImmutable;
use JsonException;

final class StatisticsService
{
    private const DEFAULT_PAGE = 1;
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private readonly UserActivityLogRepository $activityLogRepository
    ) {
    }

    /**
     * @throws ValidationException
     * @throws JsonException
     */
    public function getActivities(array $filters): array
    {
        $filters = $this->validateFilters($filters);

        $page = $filters['page'];
        $limit = $filters['limit'];
        $offset = ($page - 1) * $limit;

        $items = $this->activityLogRepository->findAll(
            $filters,
            $limit,
            $offset
        );

        $total = $this->activityLogRepository->countAll($filters);

        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];

            $item['user_id'] = $item['user_id'] === null
                ? null
                : (int) $item['user_id'];

            $item['metadata'] = $item['metadata'] === null
                ? null
                : json_decode(
                    $item['metadata'],
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
        }

        unset($item);

        return [
            'items' => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => (int) ceil($total / $limit),
            ],
        ];
    }

    private function validateFilters(array $filters): array
    {
        $errors = [];

        $dateFrom = $this->validateDate(
            $filters['date_from'] ?? null,
            'date_from',
            $errors
        );

        $dateTo = $this->validateDate(
            $filters['date_to'] ?? null,
            'date_to',
            $errors
        );

        if (
            $dateFrom !== null
            && $dateTo !== null
            && $dateFrom > $dateTo
        ) {
            $errors['date_to'] = 'End date must be greater than or equal to start date.';
        }

        $action = $filters['action'] ?? null;

        if ($action !== null && $action !== '') {
            if (
                !is_string($action)
                || ActivityAction::tryFrom($action) === null
            ) {
                $errors['action'] = 'Invalid activity action.';
            }
        }

        $user = $filters['user'] ?? null;

        if ($user !== null && !is_string($user)) {
            $errors['user'] = 'User filter must be a string.';
        }

        if (is_string($user)) {
            $user = trim($user);

            if (mb_strlen($user) > 255) {
                $errors['user'] = 'User filter cannot exceed 255 characters.';
            }
        }

        $page = $this->validatePositiveInteger(
            $filters['page'] ?? null,
            'page',
            self::DEFAULT_PAGE,
            $errors
        );

        $limit = $this->validatePositiveInteger(
            $filters['limit'] ?? null,
            'limit',
            self::DEFAULT_LIMIT,
            $errors
        );

        if ($limit > self::MAX_LIMIT) {
            $limit = self::MAX_LIMIT;
        }

        if ($errors !== []) {
            throw new ValidationException(
                'Invalid statistics filters.',
                $errors
            );
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'action' => $action ?: null,
            'user' => $user ?: null,
            'page' => $page,
            'limit' => $limit,
        ];
    }

    private function validateDate(
        mixed $value,
        string $field,
        array &$errors
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            $errors[$field] = 'Invalid date format. Expected YYYY-MM-DD.';
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (
            $date === false
            || $date->format('Y-m-d') !== $value
        ) {
            $errors[$field] = 'Invalid date format. Expected YYYY-MM-DD.';
            return null;
        }

        return $value;
    }

    private function validatePositiveInteger(
        mixed $value,
        string $field,
        int $default,
        array &$errors
    ): int {
        if ($value === null || $value === '') {
            return $default;
        }

        $validated = filter_var($value, FILTER_VALIDATE_INT);

        if ($validated === false || $validated < 1) {
            $errors[$field] = 'Value must be a positive integer.';
            return $default;
        }

        return $validated;
    }
}