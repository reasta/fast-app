<?php

declare(strict_types=1);

namespace App\Routes;

use App\Controllers\UserController;
use App\Controllers\AuthController;
use App\Controllers\PageController;
use App\Controllers\StatisticsController;
use App\Controllers\ReportsController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;

final class ApiRoutes
{
    public static function register(
        Router $router,
        UserController $userController,
        AuthController $authController,
        AuthMiddleware $authMiddleware,
        RoleMiddleware $adminMiddleware,
        CsrfMiddleware $csrfMiddleware,
        PageController $pageController,
        StatisticsController $statisticsController,
        ReportsController $reportsController
    ): void {
        // Public routes
        $router->post(
            '/api/auth/register',
            [$userController, 'register'],
            [$csrfMiddleware]
        );

        $router->post(
            '/api/auth/login',
            [$authController, 'login'],
            [$csrfMiddleware]
        );

        // Authenticated routes
        $router->post(
            '/api/auth/logout',
            [$authController, 'logout'],
            [$csrfMiddleware, $authMiddleware]
        );

        $router->get(
            '/api/auth/me',
            [$authController, 'me'],
        );

        $router->get(
            '/api/auth/csrf',
            [$authController, 'csrfToken']
        );

        // Page A
        $router->get(
            '/api/pages/a/view',
            [$pageController, 'viewA'],
            [$authMiddleware]
        );

        $router->post(
            '/api/pages/a/buy-cow',
            [$pageController, 'buyCow'],
            [$csrfMiddleware, $authMiddleware]
        );

        // Page B
        $router->get(
            '/api/pages/b/view',
            [$pageController, 'viewB'],
            [$authMiddleware]
        );

        $router->get(
            '/api/pages/b/download',
            [$pageController, 'download'],
            [$authMiddleware]
        );

        // Admin Statistics
        $router->get(
            '/api/admin/statistics',
            [$statisticsController, 'index'],
            [$authMiddleware, $adminMiddleware]
        );

        $router->get(
            '/api/admin/reports',
            [$reportsController, 'index'],
            [$authMiddleware, $adminMiddleware]
        );
        
        $router->get(
            '/api/admin/users',
            [$userController, 'index'],
            [$authMiddleware, $adminMiddleware]
        );

        $router->patch(
            '/api/admin/users/{id}/role',
            [$userController, 'updateRole'],
            [$authMiddleware, $adminMiddleware]
        );
    }
}
