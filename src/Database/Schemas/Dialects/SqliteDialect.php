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
     * SQLite increments only an INTEGER PRIMARY KEY column, declared in the column itself
     */
    protected function autoIncrementColumn(Column $column, ?string $action): string
    {
        $nullable = $column->get(Column::NULLABLE, $action);

        return $this->quote((string) $column->get(Column::NAME)) . ' INTEGER' . ($nullable ? ' ' . $nullable : '') . ' PRIMARY KEY AUTOINCREMENT';
    }

    /**
     * @inheritDoc
     */
    protected function hasInlinePrimaryKey(Column $column): bool
    {
        return $column->get(Column::AUTO_INCREMENT) !== null;
    }

    /**
     * SQLite has no INDEX or UNIQUE keys inside CREATE TABLE: they get their own statements
     */
    protected function tableKeyTypes(): array
    {
        return [Key::PRIMARY, Key::FULLTEXT, Key::SPATIAL];
    }

    /**
     * @inheritDoc
     */
    protected function indexStatements(Table $table): array
    {
        $keys = $this->keys($table);
        $statements = [];

        foreach ([Key::INDEX, Key::UNIQUE] as $type) {
            foreach ($keys[$type->value] ?? [] as $key) {
                // index names are shared by the whole database, so a default name includes the table
                $name = $key['name'] ?? $table->getName() . '_' . $key['column'] . '_' . $type->value;

                $statements[] = 'CREATE ' . ($type === Key::UNIQUE ? 'UNIQUE ' : '') . 'INDEX ' . $this->quote($name)
                    . ' ON ' . $this->quote($table->getName()) . ' (' . $this->quote($key['column']) . ');';
            }
        }

        return $statements;
    }
}
