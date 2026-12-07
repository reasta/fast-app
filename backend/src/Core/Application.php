<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Connection;
use App\Core\ExceptionHandler;
use App\Core\Request;
use App\Core\Router;
use App\Core\SessionManager;
use App\Core\CsrfTokenManager;
use App\Core\TransactionManager;
use App\Repositories\UserRepository;
use App\Repositories\UserActivityLogRepository;
use App\Routes\ApiRoutes;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Enums\UserRole;
use App\Services\UserService;
use App\Services\AuthService;
use App\Services\ActivityLoggerService;
use App\Services\StatisticsService;
use App\Services\ReportsService;
use App\Controllers\UserController;
use App\Controllers\AuthController;
use App\Controllers\PageController;
use App\Controllers\StatisticsController;
use App\Controllers\ReportsController;

use Throwable;

final class Application
{
    public function run(): void
    {
        try {
            // Session
            $sessionManager = new SessionManager();
            $sessionManager->start();

            //csrf
            $csrfTokenManager = new CsrfTokenManager($sessionManager);
            $csrfMiddleware = new CsrfMiddleware($csrfTokenManager);

            // DB connection
            $pdo = Connection::getInstance();

            // Repositories
            $userRepository = new UserRepository($pdo);
            $activityLogRepository = new UserActivityLogRepository($pdo);
            $transactionManager = new TransactionManager($pdo);

            // Services
            $activityLogger = new ActivityLoggerService($activityLogRepository);
            $userService = new UserService(
                $userRepository,
                $activityLogger,
                $transactionManager
            );
            $authService = new AuthService(
                $userRepository,
                $sessionManager,
                $csrfTokenManager,
                $activityLogger
            );
            $statisticsService = new StatisticsService($activityLogRepository);
            $reportsService = new ReportsService($activityLogRepository);

            // Middleware
            $authMiddleware = new AuthMiddleware($authService);
            $adminMiddleware = new RoleMiddleware(UserRole::ADMIN);

            // Controllers
            $userController = new UserController($userService);
            $authController = new AuthController(
                $authService,
                $csrfTokenManager
            );
            $pageController = new PageController($activityLogger);
            $statisticsController = new StatisticsController(
                $statisticsService,
                $activityLogger
            );
            $reportsController = new ReportsController($reportsService);

            // Routing
            $router = new Router();

            ApiRoutes::register(
                $router,
                $userController,
                $authController,
                $authMiddleware,
                $adminMiddleware,
                $csrfMiddleware,
                $pageController,
                $statisticsController,
                $reportsController
            );

            // Dispatch
            $request = Request::capture();
            $router->dispatch($request);
        } catch (Throwable $exception) {
            ExceptionHandler::handle($exception);
        }
    }
}
