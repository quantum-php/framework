<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Schemas\Dialects;

use Quantum\Database\Schemas\Column;
use Quantum\Database\Schemas\Table;

/**
 * Class MysqlDialect
 * @package Quantum\Database
 *
 * Writes table statements for MySQL
 */
class MysqlDialect extends SchemaDialect
{
    /**
     * @inheritDoc
     */
    protected function quote(string $name): string
    {
        return '`' . $name . '`';
    }

    /**
     * @inheritDoc
     */
    public function tableExistsSql(): string
    {
        return "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? AND table_type = 'BASE TABLE'";
    }

    /**
     * MySQL commits every schema change on its own, so a transaction around them cannot be committed or rolled back
     */
    public function supportsSchemaTransactions(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    protected function autoIncrementColumn(Column $column, ?string $action): string
    {
        return $this->plainColumnSql($column, $action) . ' AUTO_INCREMENT';
    }

    /**
     * MySQL also reads a backslash in a text value as an escape character
     */
    protected function quoteValue(string $value): string
    {
        return '\'' . str_replace(['\\', '\''], ['\\\\', '\'\''], $value) . '\'';
    }

    /**
     * MySQL keeps the comment in the column, and can place a new column after another one
     */
    protected function plainColumnSql(Column $column, ?string $action): string
    {
        return
            parent::plainColumnSql($column, $action) .
            $this->part($column->get(Column::COMMENT) === null ? null : $this->quoteValue($column->get(Column::COMMENT)), ' COMMENT ') .
            $this->part($this->quoteIfSet($column->get(Column::AFTER)), ' AFTER ');
    }

    /**
     * @inheritDoc
     */
    public function renameTable(Table $table): string
    {
        return 'RENAME TABLE ' . $this->quote($table->getName()) . ' TO ' . $this->quote($table->getNewName()) . ';';
    }

    /**
     * MySQL drops an index through its table
     */
    protected function dropIndexSql(Table $table, string $name): string
    {
        return 'ALTER TABLE ' . $this->quote($table->getName()) . ' DROP INDEX ' . $this->quote($name) . ';';
    }
}
