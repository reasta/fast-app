<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateUserActivityLogsTable extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('user_activity_logs', [
            'id' => false,
            'primary_key' => ['id'],
        ]);

        $table
            ->addColumn('id', 'biginteger', [
                'identity' => true,
                'signed' => false,
            ])
            ->addColumn('user_id', 'biginteger', [
                'signed' => false,
                'null' => true,
            ])
            ->addColumn('action', 'string', [
                'limit' => 50,
                'null' => false,
            ])
            ->addColumn('metadata', 'json', [
                'null' => true,
            ])
            ->addColumn('created_at', 'timestamp', [
                'default' => 'CURRENT_TIMESTAMP',
                'null' => false,
            ])
            ->addIndex(['user_id', 'created_at'], [
                'name' => 'idx_activity_user_date',
            ])
            ->addIndex(['action', 'created_at'], [
                'name' => 'idx_activity_action_date',
            ])
            ->addIndex(['created_at'], [
                'name' => 'idx_activity_date',
            ])
            ->addForeignKey('user_id', 'users', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_activity_user',
            ])
            ->create();
    }
}