<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Schemas\Dialects;

use Quantum\Database\Schemas\Column;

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
}
