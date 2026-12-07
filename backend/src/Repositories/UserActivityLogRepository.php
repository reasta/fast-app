<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ActivityAction;
use JsonException;
use PDO;

class UserActivityLogRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    /**
     * @throws JsonException
     */
    public function create(
        ActivityAction $action,
        ?int $userId = null,
        ?array $metadata = null
    ): void {
        $sql = '
            INSERT INTO user_activity_logs (
                user_id,
                action,
                metadata
            ) VALUES (
                :user_id,
                :action,
                :metadata
            )
        ';

        $statement = $this->pdo->prepare($sql);

        $metadataJson = $metadata === null
            ? null
            : json_encode(
                $metadata,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            );

        $statement->bindValue(
            ':user_id',
            $userId,
            $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );

        $statement->bindValue(':action', $action->value, PDO::PARAM_STR);

        $statement->bindValue(
            ':metadata',
            $metadataJson,
            $metadataJson === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );

        $statement->execute();
    }

    public function findAll(
        array $filters,
        int $limit,
        int $offset
    ): array {
        [$where, $params] = $this->buildWhere($filters);

        $sql = "
            SELECT
                logs.id,
                logs.user_id,
                users.email,
                logs.action,
                logs.metadata,
                logs.created_at
            FROM user_activity_logs AS logs
            LEFT JOIN users ON users.id = logs.user_id
            {$where}
            ORDER BY logs.created_at DESC, logs.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);

        $statement->execute();

        return $statement->fetchAll();
    }

    public function countAll(array $filters): int
    {
        [$where, $params] = $this->buildWhere($filters);

        $sql = "
            SELECT COUNT(*)
            FROM user_activity_logs AS logs
            LEFT JOIN users ON users.id = logs.user_id
            {$where}
        ";

        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }

        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    private function buildWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['date_from'])) {
            $conditions[] = 'logs.created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = 'logs.created_at < DATE_ADD(:date_to, INTERVAL 1 DAY)';
            $params[':date_to'] = $filters['date_to'];
        }

        if (!empty($filters['user'])) {
            $conditions[] = 'users.email LIKE :user';
            $params[':user'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['action'])) {
            $conditions[] = 'logs.action = :action';
            $params[':action'] = $filters['action'];
        }

        $where = $conditions
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        return [$where, $params];
    }

    public function getDailyReport(string $dateFrom, string $dateTo): array
{
    $sql = "
        SELECT
            DATE(created_at) AS report_date,

            SUM(
                CASE
                    WHEN action = 'view-page'
                    AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.page')) = 'A'
                    THEN 1 ELSE 0
                END
            ) AS page_views_a,

            SUM(
                CASE
                    WHEN action = 'view-page'
                    AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.page')) = 'B'
                    THEN 1 ELSE 0
                END
            ) AS page_views_b,

            SUM(
                CASE
                    WHEN action = 'button-click'
                    AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.button')) = 'buy-cow'
                    THEN 1 ELSE 0
                END
            ) AS buy_cow_clicks,

            SUM(
                CASE
                    WHEN action = 'button-click'
                    AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.button')) = 'download'
                    THEN 1 ELSE 0
                END
            ) AS download_clicks

        FROM user_activity_logs

        WHERE created_at >= :date_from
          AND created_at < DATE_ADD(:date_to, INTERVAL 1 DAY)
          AND (
              (
                  action = 'view-page'
                  AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.page')) IN ('A', 'B')
              )
              OR
              (
                  action = 'button-click'
                  AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.button')) IN ('buy-cow', 'download')
              )
          )

        GROUP BY DATE(created_at)
        ORDER BY report_date ASC
    ";

    $statement = $this->pdo->prepare($sql);

    $statement->execute([
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ]);

    return $statement->fetchAll();
}
}