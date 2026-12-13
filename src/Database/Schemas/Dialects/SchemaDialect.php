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
use Quantum\Database\Enums\Type;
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
     * @inheritDoc
     */
    public function supportsSchemaTransactions(): bool
    {
        return true;
    }

    /**
     * Builds the definition of an auto-increment column
     */
    abstract protected function autoIncrementColumn(Column $column, ?string $action): string;

    /**
     * @inheritDoc
     */
    public function createTable(Table $table): array
    {
        $definitions = [...$this->columnDefinitions($table), ...$this->keyDefinitions($table, '', $this->tableKeyTypes())];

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
        $changes = [...$this->columnDefinitions($table), ...$this->keyDefinitions($table, 'ADD ', $this->tableKeyTypes())];

        // indexes are dropped first, so a column they use can be changed and a dropped name used again
        return [
            ...$this->dropIndexStatements($table),
            ...$this->alterTableStatements($table, $changes),
            ...$this->indexStatements($table),
        ];
    }

    /**
     * Builds the ALTER TABLE statements of the changes: one statement with all of them
     * @param array<int, string> $changes
     * @return array<int, string>
     */
    protected function alterTableStatements(Table $table, array $changes): array
    {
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
     * Builds the change of a column in ALTER TABLE: ADD, MODIFY, RENAME or DROP
     */
    protected function changedColumnSql(Column $column, string $action): string
    {
        return $action . ' COLUMN ' . $this->columnSql($column, $action);
    }

    /**
     * Builds the definition of a column without auto-increment
     */
    protected function plainColumnSql(Column $column, ?string $action): string
    {
        return
            $this->part($this->quoteIfSet($column->get(Column::NAME))) .
            $this->part($this->quoteIfSet($column->get(Column::NEW_NAME)), ' TO ') .
            $this->typeSql($column) .
            $this->part($column->get(Column::NULLABLE, $action), ' ') .
            $this->part($this->defaultSql($column), ' DEFAULT ') .
            $this->part($this->checkSql($column), ' ');
    }

    /**
     * Builds the CHECK that keeps an enum column to its values, for a database without an ENUM type.
     * It is named enum_<column>, so a change of the column can tell it from a check written by hand
     * @throws DatabaseException
     */
    protected function checkSql(Column $column): ?string
    {
        if (!$this->isEnum($column)) {
            return null;
        }

        // CHECK (... IN ()) would reject every value
        if (empty($column->get(Column::CONSTRAINT))) {
            throw DatabaseException::methodNotSupported('enum without values', static::class);
        }

        $name = (string) $column->get(Column::NAME);

        return 'CONSTRAINT ' . $this->quote('enum_' . $name) . ' CHECK (' . $this->quote($name) . ' IN (' . $this->part($column->get(Column::CONSTRAINT)) . '))';
    }

    /**
     * Tells whether the column is an enum
     */
    protected function isEnum(Column $column): bool
    {
        return Type::tryFrom(strtolower((string) $column->get(Column::TYPE))) === Type::ENUM;
    }

    /**
     * Gets the default of a column as SQL: a text value quoted, an expression such as CURRENT_TIMESTAMP as it is
     */
    protected function defaultSql(Column $column): ?string
    {
        $default = $column->get(Column::DEFAULT);

        if ($default === null) {
            return null;
        }

        return $column->defaultQuoted() ? $this->quoteValue((string) $default) : (string) $default;
    }

    /**
     * Quotes a text value, such as a default or a comment
     */
    protected function quoteValue(string $value): string
    {
        return '\'' . str_replace('\'', '\'\'', $value) . '\'';
    }

    /**
     * Builds the type of a column: a type the schema builder supports in the database's own form, any other as it is given
     */
    protected function typeSql(Column $column): string
    {
        $name = $column->get(Column::TYPE);

        if ($name === null) {
            return '';
        }

        $type = Type::tryFrom(strtolower($name));

        return ' ' . ($type === null ? $this->nativeType($column) : $this->portableType($type, $column));
    }

    /**
     * Builds a type the schema builder supports, in the database's own form
     */
    abstract protected function portableType(Type $type, Column $column): string;

    /**
     * Builds a type the schema builder does not know, as it is given, with its size
     */
    protected function nativeType(Column $column): string
    {
        return $column->get(Column::TYPE) . $this->size($column);
    }

    /**
     * Builds the size of a column, such as (255) or (10,2), or nothing when it has none
     */
    protected function size(Column $column): string
    {
        return $this->part($column->get(Column::CONSTRAINT), '(', ')');
    }

    /**
     * Gets the keys of the table by type, each with its columns in key order
     * @return array<string, array<int, array{columns: array<int, string>, name: string|null}>>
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

            if ($type === Key::PRIMARY && array_intersect($index->getColumns(), $inlinePrimaryKeyColumns) !== []) {
                // a column can declare the primary key itself only when it is the whole key
                if (count($index->getColumns()) > 1) {
                    throw DatabaseException::methodNotSupported('autoIncrement() in a primary key over several columns', static::class);
                }

                continue;
            }

            $keys[$type->value][] = ['columns' => $index->getColumns(), 'name' => $index->getName()];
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
     * Builds the statements that drop indexes
     * @return array<int, string>
     */
    protected function dropIndexStatements(Table $table): array
    {
        return array_map(fn (string $name): string => 'DROP INDEX ' . $this->quote($name) . ';', $table->getDroppedIndexes());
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
     * @return array<int, string>
     */
    private function columnDefinitions(Table $table): array
    {
        $columns = [];

        foreach ($table->getColumns() as $entry) {
            $columns[] = $entry['action'] ? $this->changedColumnSql($entry['column'], $entry['action']) : $this->columnSql($entry['column'], null);
        }

        return $columns;
    }

    /**
     * Builds the primary key and the index keys of the given types
     * @param array<int, Key> $types
     * @return array<int, string>
     */
    private function keyDefinitions(Table $table, string $prefix, array $types): array
    {
        $keys = $this->keys($table);
        $sql = [];

        foreach ($types as $type) {
            if (!isset($keys[$type->value])) {
                continue;
            }

            if ($type === Key::PRIMARY) {
                // the table has one primary key, over all its columns
                $sql[] = $prefix . 'PRIMARY KEY (' . $this->columnList($keys[$type->value][0]['columns']) . ')';
                continue;
            }

            foreach ($keys[$type->value] as $key) {
                $sql[] = $prefix . strtoupper($type->value) . ' ' . $this->quote((string) $key['name']) . ' (' . $this->columnList($key['columns']) . ')';
            }
        }

        return $sql;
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
                $statements[] = 'CREATE ' . ($type === Key::UNIQUE ? 'UNIQUE ' : '') . 'INDEX ' . $this->quote((string) $key['name'])
                    . ' ON ' . $this->quote($table->getName()) . ' (' . $this->columnList($key['columns']) . ');';
            }
        }

        return $statements;
    }

    /**
     * Quotes the columns of a key and joins them, in key order
     * @param array<int, string> $columns
     */
    private function columnList(array $columns): string
    {
        return implode(', ', array_map($this->quote(...), $columns));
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

        return $before . (is_array($value) ? implode(', ', array_map(fn ($item): string => $this->quoteValue((string) $item), $value)) : $value) . $after;
    }
}
