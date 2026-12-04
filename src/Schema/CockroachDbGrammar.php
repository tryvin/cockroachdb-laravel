<?php

namespace YlsIdeas\CockroachDb\Schema;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Grammars\PostgresGrammar;
use Illuminate\Support\Fluent;
use YlsIdeas\CockroachDb\Exceptions\FeatureNotSupportedException;

class CockroachDbGrammar extends PostgresGrammar
{
    /**
     * CockroachDB commits a transaction as soon as it hits DDL, so wrapping
     * migrations in one breaks the commit Laravel issues afterwards.
     *
     * @var bool
     */
    protected $transactions = false;

    /**
     * Compile the query to determine the tables.
     *
     * CockroachDB doesn't yet support pg_total_relation_size()
     * https://github.com/cockroachdb/cockroach/issues/20712
     * https://github.com/cockroachdb/cockroach/pull/59604
     *
     * @param  string|string[]|null  $schema
     * @return string
     */
    public function compileTables($schema)
    {
        return 'select c.relname as name, n.nspname as schema, -1 as size, '
            . 'obj_description(c.oid, \'pg_class\') as comment from pg_class c, pg_namespace n '
            . 'where c.relkind = \'r\' and n.oid = c.relnamespace and '
            . $this->compileSchemaWhereClause($schema, 'n.nspname')
            . ' order by n.nspname, c.relname';
    }

    /**
     * Compile a fulltext index key command.
     *
     * @param  \Illuminate\Database\Schema\Blueprint  $blueprint
     * @param  \Illuminate\Support\Fluent  $command
     * @return string
     *
     * @throws \RuntimeException
     */
    public function compileFulltext(Blueprint $blueprint, Fluent $command)
    {
        throw new FeatureNotSupportedException('Fulltext indexes are not supported by CockroachDB as of version 2.5');
    }

    /**
     * Compile a drop fulltext index command.
     *
     * @param  \Illuminate\Database\Schema\Blueprint  $blueprint
     * @param  \Illuminate\Support\Fluent  $command
     * @return string
     */
    public function compileDropFullText(Blueprint $blueprint, Fluent $command)
    {
        return $this->compileDropIndex($blueprint, $command);
    }

    /**
     * Compile a drop unique key command.
     *
     * CockroachDB doesn't support alter table for dropping unique indexes.
     * https://github.com/cockroachdb/cockroach/issues/42840?version=v22.1
     *
     * @param  \Illuminate\Database\Schema\Blueprint  $blueprint
     * @param  \Illuminate\Support\Fluent  $command
     * @return string
     */
    public function compileDropUnique(Blueprint $blueprint, Fluent $command)
    {
        $index = $this->wrap($command->get('index'));

        return "drop index {$this->wrapTable($blueprint)}@{$index} cascade";
    }

    public function compileInvertedIndex(Blueprint $blueprint, Fluent $command)
    {
        $algorithm = $command->get('algorithm');

        return sprintf(
            'create inverted index %s on %s%s (%s)',
            $this->wrap($command->get('index')),
            $this->wrapTable($blueprint),
            $algorithm ? ' using '.$algorithm : '',
            $this->columnize($command->get('columns'))
        );
    }
}
