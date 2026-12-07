<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;
use LogicException;

class TransactionManager
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function run(callable $callback): mixed
    {
        if ($this->pdo->inTransaction()) {
            throw new LogicException(
                'A transaction is already active.'
            );
        }

        try {
            $this->pdo->beginTransaction();

            $result = $callback();

            $this->pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}