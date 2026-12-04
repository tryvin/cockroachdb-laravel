<?php

namespace YlsIdeas\CockroachDb\Tests\Integration\Database;

use Illuminate\Support\Facades\DB;

class ConnectorSettingsTest extends DatabaseTestCase
{
    public function test_connection_disables_autocommit_before_ddl(): void
    {
        $value = DB::connection()->scalar('SHOW autocommit_before_ddl');

        $this->assertSame('off', strtolower((string) $value));
    }

    public function test_connection_disables_schema_locking_on_new_tables(): void
    {
        $value = DB::connection()->scalar('SHOW create_table_with_schema_locked');

        $this->assertSame('off', strtolower((string) $value));
    }

    public function test_schema_changes_roll_back_with_the_transaction(): void
    {
        $connection = DB::connection();
        $this->expectException(\RuntimeException::class);

        try {
            $connection->transaction(function ($connection) {
                $connection->statement('CREATE TABLE connector_settings_probe (id INT PRIMARY KEY)');

                throw new \RuntimeException('roll back');
            });
        } finally {
            $this->assertFalse($connection->getSchemaBuilder()->hasTable('connector_settings_probe'));
        }
    }
}
