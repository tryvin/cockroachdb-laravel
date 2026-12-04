<?php

namespace YlsIdeas\CockroachDb;

use Illuminate\Database\Connectors\ConnectorInterface;
use Illuminate\Database\Connectors\PostgresConnector;
use PDO;

class CockroachDbConnector extends PostgresConnector implements ConnectorInterface
{
    /**
     * Establish a database connection.
     *
     * @param  array  $config
     * @return PDO
     */
    public function connect(array $config)
    {
        $connection = parent::connect($config);

        $connection->prepare('SET autocommit_before_ddl = off;')->execute();
        $connection->prepare('SET create_table_with_schema_locked = off;')->execute();

        return $connection;
    }

    /**
     * When using CockroachDB serverless it's possible to apply a namespace to the name of the database
     * which then allows for the service to recognise which cluster is being used.
     */
    protected function getDsn(array $config): string
    {
        if (($config['cluster'] ?? false) && $config['cluster'] != '') {
            $config['database'] = implode('.', [$config['cluster'], $config['database']]);
        }

        return parent::getDsn($config);
    }
}
