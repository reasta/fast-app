<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Repositories\UserActivityLogRepository;
use App\Exceptions\ValidationException;
use App\Services\ReportsService;
use PHPUnit\Framework\TestCase;

final class ReportsServiceTest extends TestCase
{
    public function testBuildsContinuousDailyReportAndFillsMissingDaysWithZeroes(): void
    {
        // Arrange
        $repository = $this->createStub(UserActivityLogRepository::class);

        $repository->method('getDailyReport')
            ->willReturn([
                [
                    'report_date' => '2026-12-01',
                    'page_views_a' => '4',
                    'page_views_b' => '2',
                    'buy_cow_clicks' => '1',
                    'download_clicks' => '3',
                ],
                [
                    'report_date' => '2026-12-03',
                    'page_views_a' => '1',
                    'page_views_b' => '0',
                    'buy_cow_clicks' => '0',
                    'download_clicks' => '2',
                ],
            ]);

        $service = new ReportsService($repository);

        // Act
        $result = $service->getDailyReport([
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-03',
        ]);
        $missingDay = $result['items'][1];

        // Assert
        self::assertCount(3, $result['items']);
        self::assertSame('2026-12-02', $missingDay['date']); 
        self::assertSame(0, $missingDay['page_views_a']);
        self::assertSame(0, $missingDay['page_views_b']);
        self::assertSame(0, $missingDay['buy_cow_clicks']);
        self::assertSame(0, $missingDay['download_clicks']);
    }

    public function testRejectsDateRangeWhereStartIsAfterEnd(): void
    {
        $repository = $this->createMock(UserActivityLogRepository::class);
        $repository->expects(self::never())->method('getDailyReport');

        $this->expectException(ValidationException::class);
        (new ReportsService($repository))->getDailyReport([
            'date_from' => '2026-12-20',
            'date_to' => '2026-12-10',
        ]);
    }
}
