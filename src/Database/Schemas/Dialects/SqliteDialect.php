<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Schemas\Dialects;

use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Schemas\Column;
use Quantum\Database\Schemas\Table;
use Quantum\Database\Enums\Key;

/**
 * Class SqliteDialect
 * @package Quantum\Database
 *
 * Writes table statements for SQLite
 */
class SqliteDialect extends SchemaDialect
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
        return "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ? COLLATE NOCASE";
    }

    /**
     * @inheritDoc
     */
    public function indexExistsSql(): ?string
    {
        return "SELECT 1 FROM sqlite_master WHERE type = 'index' AND tbl_name = ? COLLATE NOCASE AND name = ? COLLATE NOCASE";
    }

    /**
     * SQLite refuses to drop a column that an index uses
     * @inheritDoc
     */
    public function columnIndexesSql(): ?string
    {
        // an index without SQL belongs to a constraint of the table, and cannot be dropped
        return "SELECT m.name AS name FROM sqlite_master m, pragma_index_info(m.name) i WHERE m.type = 'index' AND m.sql IS NOT NULL AND m.tbl_name = ? COLLATE NOCASE AND i.name = ? COLLATE NOCASE";
    }

    /**
     * SQLite increments only an INTEGER PRIMARY KEY column, declared in the column itself
     */
    protected function autoIncrementColumn(Column $column, ?string $action): string
    {
        $nullable = $column->get(Column::NULLABLE, $action);

        return $this->quote((string) $column->get(Column::NAME)) . ' INTEGER' . ($nullable ? ' ' . $nullable : '') . ' PRIMARY KEY AUTOINCREMENT';
    }

    /**
     * SQLite has no column attributes such as UNSIGNED
     */
    protected function typeSql(Column $column): string
    {
        return $this->part($column->get(Column::TYPE), ' ') . $this->part($column->get(Column::CONSTRAINT), '(', ')');
    }

    /**
     * @inheritDoc
     */
    protected function hasInlinePrimaryKey(Column $column): bool
    {
        return $column->get(Column::AUTO_INCREMENT) !== null;
    }

    /**
     * SQLite has no FULLTEXT or SPATIAL keys of MySQL's kind
     */
    protected function supportedKeyTypes(): array
    {
        return [Key::PRIMARY, Key::INDEX, Key::UNIQUE];
    }

    /**
     * SQLite has no INDEX or UNIQUE keys inside CREATE TABLE: they get their own CREATE INDEX statements
     */
    protected function tableKeyTypes(): array
    {
        return [Key::PRIMARY];
    }

    /**
     * SQLite cannot add a primary key to an existing table without rebuilding it
     * @inheritDoc
     */
    public function alterTable(Table $table): array
    {
        foreach ($table->getIndexes() as $index) {
            if ($index->getType() === Key::PRIMARY) {
                throw DatabaseException::methodNotSupported('a primary key on an existing table', static::class);
            }
        }

        return parent::alterTable($table);
    }

    /**
     * SQLite takes one change per ALTER TABLE, so every change is a statement of its own
     * @inheritDoc
     */
    protected function alterTableStatements(Table $table, array $changes): array
    {
        return array_map(fn (string $change): string => 'ALTER TABLE ' . $this->quote($table->getName()) . ' ' . $change . ';', $changes);
    }
}
