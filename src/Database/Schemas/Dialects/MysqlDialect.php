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
use Quantum\Database\Enums\Type;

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
     * MySQL drops an index through its table
     */
    public function indexExistsSql(): ?string
    {
        return null;
    }

    /**
     * MySQL would keep an index over the other columns, so it is dropped as a whole, as on SQLite and PostgreSQL.
     * The primary key stays
     * @inheritDoc
     */
    public function columnIndexesSql(): ?string
    {
        return "SELECT index_name AS name FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? AND index_name <> 'PRIMARY'";
    }

    /**
     * MySQL has an ENUM type, so the schema builder writes no checks
     */
    public function columnChecksSql(): ?string
    {
        return null;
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
     * The supported types are MySQL's own
     */
    protected function portableType(Type $type, Column $column): string
    {
        return $this->nativeType($column);
    }

    /**
     * MySQL has an ENUM type, which keeps the column to its values itself
     */
    protected function checkSql(Column $column): ?string
    {
        return null;
    }

    /**
     * MySQL writes a type with its attribute, such as UNSIGNED
     */
    protected function nativeType(Column $column): string
    {
        return parent::nativeType($column) . $this->part($column->get(Column::ATTRIBUTE), ' ');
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
     * MySQL drops an index in the ALTER TABLE of the other changes, see alterTableStatements()
     */
    protected function dropIndexStatements(Table $table): array
    {
        return [];
    }

    /**
     * MySQL commits every statement on its own, so the drops go into one with the other changes:
     * when a change fails, the indexes are still there
     * @inheritDoc
     */
    protected function alterTableStatements(Table $table, array $changes): array
    {
        $drops = array_map(fn (string $name): string => 'DROP INDEX ' . $this->quote($name), $table->getDroppedIndexes());

        return parent::alterTableStatements($table, [...$drops, ...$changes]);
    }
}
