<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ActivityLoggerService;
use App\Core\TransactionManager;
use App\Repositories\UserRepository;
use App\Enums\UserRole;
use App\Exceptions\AuthorizationException;
use App\Exceptions\ValidationException;
use App\Services\UserService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserFactory;

final class UserServiceTest extends TestCase
{
    private UserRepository&MockObject $users;
    private ActivityLoggerService&MockObject $logger;
    private TransactionManager&MockObject $transactions;
    private UserService $service;

    protected function setUp(): void
    {
        $this->users = $this->createMock(UserRepository::class);
        $this->logger = $this->createMock(ActivityLoggerService::class);
        $this->transactions = $this->createMock(TransactionManager::class);

        $this->service = new UserService(
            $this->users,
            $this->logger,
            $this->transactions
        );
    }

    public function testRegisterCreateUser(): void
    {
        // Arrange
        $user = UserFactory::make(id: 42);
        $this->users->method('existsByEmail')->willReturn(false);
        $this->users->expects(self::once())
            ->method('create')
            ->willReturn($user);

        // Act
        $result = $this->service->register('new@example.com', 'StrongPass123');

        // Assert
        self::assertSame($user, $result);
    }

    public function testRegisterRejectsInvalidEmail(): void
    {
        // Arrange
        $this->users->expects(self::never())->method('create');

        $this->expectException(ValidationException::class);

        // Act & Assert
        $this->service->register('not-an-email', 'StrongPass123');
    }

    #[DataProvider('invalidRegistrationData')]
    public function testRegisterRejectsInvalidInput(
        string $email,
        string $password
    ): void {
        // Arrange
        $this->users->expects(self::never())
            ->method('create');

        $this->expectException(ValidationException::class);

        // Act & Assert
        $this->service->register($email, $password);
    }

    public static function invalidRegistrationData(): array
    {
        return [
            'invalid email' => [
                'not-an-email',
                'StrongPass123'
            ],
            'short password' => [
                'user@example.com',
                '1234567'
            ],
            'long password' => [
                'user@example.com',
                str_repeat('a', 73)
            ]
        ];
    }

    public function testChangeRoleProtectsTheLastAdministrator(): void
    {
        // Arrange
        $this->allowTransactionCallback();
        $admin = UserFactory::make(id: 20, role: UserRole::ADMIN);
        $this->users->method('findByExternalId')->willReturn($admin);
        $this->users->method('countAdmins')->willReturn(1);
        $this->users->method('updateRole');

        $this->expectException(AuthorizationException::class);

        // Act & Assert
        $this->service->changeRole($admin->externalId, 'user', 99);
    }

    private function allowTransactionCallback(): void
    {
        $this->transactions->method('run')->willReturnCallback(
            static fn(callable $callback): mixed => $callback()
        );
    }
}
