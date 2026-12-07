<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Schemas\Dialects;

use Quantum\Database\Contracts\SchemaDialectInterface;
use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Schemas\Column;
use Quantum\Database\Schemas\Table;
use Quantum\Database\Enums\Key;

/**
 * Class SchemaDialect
 * @package Quantum\Database
 *
 * Builds the table statements that the databases share.
 * A dialect only says how its database quotes a name and writes an auto-increment column.
 */
abstract class SchemaDialect implements SchemaDialectInterface
{
    /**
     * Quotes a table, column or index name
     */
    abstract protected function quote(string $name): string;

    /**
     * Builds the definition of an auto-increment column
     */
    abstract protected function autoIncrementColumn(Column $column, ?string $action): string;

    /**
     * @inheritDoc
     */
    public function createTable(Table $table): array
    {
        $definitions = array_filter([$this->columnsSql($table), $this->keysSql($table, '', $this->tableKeyTypes())]);

        if ($definitions === []) {
            return [];
        }

        return [
            'CREATE TABLE ' . $this->quote($table->getName()) . ' (' . implode(', ', $definitions) . ');',
            ...$this->indexStatements($table),
        ];
    }

    /**
     * @inheritDoc
     */
    public function alterTable(Table $table): array
    {
        $changes = array_filter([$this->columnsSql($table), $this->keysSql($table, 'ADD ', Key::cases()), $this->dropIndexesSql($table)]);

        if ($changes === []) {
            return [];
        }

        return ['ALTER TABLE ' . $this->quote($table->getName()) . ' ' . implode(', ', $changes) . ';'];
    }

    /**
     * @inheritDoc
     */
    public function renameTable(Table $table): string
    {
        return 'ALTER TABLE ' . $this->quote($table->getName()) . ' RENAME TO ' . $this->quote($table->getNewName()) . ';';
    }

    /**
     * @inheritDoc
     */
    public function dropTable(Table $table): string
    {
        return 'DROP TABLE ' . $this->quote($table->getName());
    }

    /**
     * Builds the definition of a column
     */
    protected function columnSql(Column $column, ?string $action): string
    {
        if ($column->get(Column::AUTO_INCREMENT) !== null) {
            return $this->autoIncrementColumn($column, $action);
        }

        return $this->plainColumnSql($column, $action);
    }

    /**
     * Builds the definition of a column without auto-increment
     */
    protected function plainColumnSql(Column $column, ?string $action): string
    {
        $default = $column->defaultQuoted() ? '\'' : '';

        return
            $this->part($this->quoteIfSet($column->get(Column::NAME))) .
            $this->part($this->quoteIfSet($column->get(Column::NEW_NAME)), ' TO ') .
            $this->typeSql($column) .
            $this->part($column->get(Column::NULLABLE, $action), ' ') .
            $this->part($column->get(Column::DEFAULT), ' DEFAULT ' . $default, $default);
    }

    /**
     * Builds the type of a column, with its size and attribute
     */
    protected function typeSql(Column $column): string
    {
        return
            $this->part($column->get(Column::TYPE), ' ') .
            $this->part($column->get(Column::CONSTRAINT), '(', ')') .
            $this->part($column->get(Column::ATTRIBUTE), ' ');
    }

    /**
     * Gets the keys of the table by type, in the order of the columns
     * @return array<string, array<int, array{column: string, name: string|null}>>
     * @throws DatabaseException
     */
    protected function keys(Table $table): array
    {
        $keys = [];
        $inlinePrimaryKeyColumns = $this->inlinePrimaryKeyColumns($table);

        foreach ($table->getIndexes() as $index) {
            $type = $index->getType();

            if (!in_array($type, $this->supportedKeyTypes(), true)) {
                throw DatabaseException::methodNotSupported($type->value, static::class);
            }

            foreach ($index->getColumns() as $column) {
                // a column that declares its primary key itself needs no separate one, but keeps any other key
                if ($type === Key::PRIMARY && in_array($column, $inlinePrimaryKeyColumns, true)) {
                    continue;
                }

                $keys[$type->value][] = ['column' => $column, 'name' => $index->getName()];
            }
        }

        return $keys;
    }

    /**
     * Tells whether the column declares its primary key itself, so the table needs no separate one
     */
    protected function hasInlinePrimaryKey(Column $column): bool
    {
        return false;
    }

    /**
     * Gets the key types the database can build
     * @return array<int, Key>
     */
    protected function supportedKeyTypes(): array
    {
        return Key::cases();
    }

    /**
     * Gets the key types that CREATE TABLE writes inside the table definition
     * @return array<int, Key>
     */
    protected function tableKeyTypes(): array
    {
        return Key::cases();
    }

    /**
     * Gets the names of the columns that declare their primary key themselves
     * @return array<int, string>
     */
    private function inlinePrimaryKeyColumns(Table $table): array
    {
        $names = [];

        foreach ($table->getColumns() as $entry) {
            if ($this->hasInlinePrimaryKey($entry['column'])) {
                $names[] = (string) $entry['column']->get(Column::NAME);
            }
        }

        return $names;
    }

    /**
     * Builds the column definitions of the table
     */
    private function columnsSql(Table $table): string
    {
        $columns = [];

        foreach ($table->getColumns() as $entry) {
            if ($entry['action'] === Column::ADD_INDEX || $entry['action'] === Column::DROP_INDEX) {
                continue;
            }

            $columns[] = ($entry['action'] ? $entry['action'] . ' COLUMN ' : '') . $this->columnSql($entry['column'], $entry['action']);
        }

        return implode(', ', $columns);
    }

    /**
     * Builds the primary key and the index keys of the given types
     * @param array<int, Key> $types
     */
    private function keysSql(Table $table, string $prefix, array $types): string
    {
        $keys = $this->keys($table);
        $sql = [];

        foreach ($types as $type) {
            if (!isset($keys[$type->value])) {
                continue;
            }

            if ($type === Key::PRIMARY) {
                // the primary key is one key over all its columns
                $columns = array_map(fn (array $key): string => $this->quote($key['column']), $keys[$type->value]);
                $sql[] = $prefix . 'PRIMARY KEY (' . implode(', ', $columns) . ')';
                continue;
            }

            foreach ($keys[$type->value] as $key) {
                $name = $key['name'] ? ' ' . $this->quote($key['name']) : '';
                $sql[] = $prefix . strtoupper($type->value) . $name . ' (' . $this->quote($key['column']) . ')';
            }
        }

        return implode(', ', $sql);
    }

    /**
     * Builds a CREATE INDEX statement for each index and unique key that is not written inside CREATE TABLE
     * @return array<int, string>
     */
    private function indexStatements(Table $table): array
    {
        $keys = $this->keys($table);
        $statements = [];

        foreach ([Key::INDEX, Key::UNIQUE] as $type) {
            if (in_array($type, $this->tableKeyTypes(), true)) {
                continue;
            }

            foreach ($keys[$type->value] ?? [] as $key) {
                // index names are shared by the whole database, so a default name includes the table
                $name = $key['name'] ?? $table->getName() . '_' . $key['column'] . '_' . $type->value;

                $statements[] = 'CREATE ' . ($type === Key::UNIQUE ? 'UNIQUE ' : '') . 'INDEX ' . $this->quote($name)
                    . ' ON ' . $this->quote($table->getName()) . ' (' . $this->quote($key['column']) . ');';
            }
        }

        return $statements;
    }

    /**
     * Builds the statements that drop indexes
     */
    private function dropIndexesSql(Table $table): string
    {
        $drops = [];

        foreach ($table->getColumns() as $entry) {
            $index = $entry['column']->get('indexDrop');

            if ($index) {
                $drops[] = 'DROP INDEX ' . $this->quote($index);
            }
        }

        return implode(', ', $drops);
    }

    /**
     * Quotes a name when it is set
     */
    protected function quoteIfSet(?string $name): ?string
    {
        return $name === null ? null : $this->quote($name);
    }

    /**
     * Wraps a part of a definition, or leaves it out when it is not set
     * @param mixed $value
     */
    protected function part($value, string $before = '', string $after = ''): string
    {
        if ($value === null) {
            return '';
        }

        return $before . (is_array($value) ? "'" . implode("', '", $value) . "'" : $value) . $after;
    }
}
