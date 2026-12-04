<?php

namespace YlsIdeas\CockroachDb\Tests\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Fluent;
use PHPUnit\Framework\TestCase;
use YlsIdeas\CockroachDb\Builder\CockroachDbBuilder;
use YlsIdeas\CockroachDb\CockroachDbConnection;

class DatabaseCockroachDbBuilderTest extends TestCase
{
    public function test_schema_builder_is_a_cockroach_builder(): void
    {
        $connection = $this->connection();

        $this->assertInstanceOf(CockroachDbBuilder::class, $connection->getSchemaBuilder());
    }

    public function test_compile_tables_avoids_pg_total_relation_size(): void
    {
        $sql = $this->connection()->getSchemaGrammar()->compileTables(null);

        $this->assertStringContainsString('-1 as size', $sql);
        $this->assertStringNotContainsString('pg_total_relation_size', $sql);
        $this->assertStringContainsString("c.relkind = 'r'", $sql);
        $this->assertStringContainsString("n.nspname <> 'information_schema'", $sql);
        $this->assertStringContainsString("n.nspname not like 'pg\\_%'", $sql);
    }

    public function test_compile_tables_filters_a_single_schema(): void
    {
        $sql = $this->connection()->getSchemaGrammar()->compileTables('tenant');

        $this->assertStringContainsString("n.nspname = 'tenant'", $sql);
    }

    public function test_compile_tables_filters_multiple_schemas(): void
    {
        $sql = $this->connection()->getSchemaGrammar()->compileTables(['public', 'tenant']);

        $this->assertStringContainsString("n.nspname in ('public', 'tenant')", $sql);
    }

    public function test_create_database_uses_the_configured_charset(): void
    {
        $grammar = $this->connection(['charset' => 'utf8'])->getSchemaGrammar();

        $this->assertSame(
            'create database "my_database" encoding "utf8"',
            $grammar->compileCreateDatabase('my_database')
        );
    }

    public function test_drop_database_if_exists(): void
    {
        $grammar = $this->connection()->getSchemaGrammar();

        $this->assertSame(
            'drop database if exists "my_database"',
            $grammar->compileDropDatabaseIfExists('my_database')
        );
    }

    public function test_drop_unique_compiles_a_cockroach_index_drop(): void
    {
        $connection = $this->connection();
        $blueprint = new Blueprint($connection, 'users');
        $blueprint->dropUnique('users_email_unique');

        $this->assertSame(
            ['drop index "users"@"users_email_unique" cascade'],
            $blueprint->toSql($connection, $connection->getSchemaGrammar())
        );
    }

    public function test_compile_inverted_index(): void
    {
        $connection = $this->connection();
        $blueprint = new Blueprint($connection, 'pages');
        $command = new Fluent([
            'index' => 'pages_slug_inverted',
            'columns' => ['slug'],
        ]);

        $this->assertSame(
            'create inverted index "pages_slug_inverted" on "pages" ("slug")',
            $connection->getSchemaGrammar()->compileInvertedIndex($blueprint, $command)
        );
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function connection(array $config = []): CockroachDbConnection
    {
        $connection = new CockroachDbConnection(
            pdo: new \PDO('sqlite::memory:'),
            database: 'database',
            tablePrefix: '',
            config: $config
        );

        $connection->useDefaultSchemaGrammar();

        return $connection;
    }
}
