<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Enums\ActivityAction;
use App\Services\ActivityLoggerService;
use App\Exceptions\FileNotFoundException;

final class PageController
{
    public function __construct(
        private readonly ActivityLoggerService $activityLogger
    ) {}

    public function viewA(Request $request): void
    {
        $this->logPageView($request, 'A');

        Response::success(
            message: 'Page A loaded.'
        )->send();
    }

    public function viewB(Request $request): void
    {
        $this->logPageView($request, 'B');

        Response::success(
            message: 'Page B loaded.'
        )->send();
    }

    public function buyCow(Request $request): void
    {
        $user = $request->getAttribute('user');

        $this->activityLogger->log(
            action: ActivityAction::BUTTON_CLICK,
            userId: $user->id,
            metadata: [
                'button' => 'buy-cow',
                'page' => 'A',
            ]
        );

        // Intentionally using the exact success message from the task requirements
        Response::success(
            message: 'thankYou'
        )->send();
    }

    public function download(Request $request): void
    {
        $storagePath = dirname(__DIR__, 2) . '/filestorage/downloads/';
        $fileName =  'muuu.exe';
        $filePath = $storagePath .$fileName;

        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new FileNotFoundException('Download file is unavailable.');
        }

        $user = $request->getAttribute('user');

        $this->activityLogger->log(
            action: ActivityAction::BUTTON_CLICK,
            userId: $user->id,
            metadata: [
                'button' => 'download',
                'page' => 'B',
            ]
        );

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename=' . $fileName);
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-store');

        readfile($filePath);
        exit;
    }

    private function logPageView(Request $request, string $page): void
    {
        $user = $request->getAttribute('user');

        $this->activityLogger->log(
            action: ActivityAction::VIEW_PAGE,
            userId: $user->id,
            metadata: [
                'page' => $page,
            ]
        );
    }
}
