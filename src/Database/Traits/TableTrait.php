<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Traits;

use Quantum\Database\Enums\DatabaseType;
use Quantum\Database\Enums\TableAction;
use Quantum\Database\Schemas\Column;
use Quantum\Database\Enums\Key;

/**
 * Trait TableTrait
 * @package Quantum\Database
 */
trait TableTrait
{
    /**
     * Generates create table statement
     */
    protected function createTableSql(): string
    {
        $tableSchema = array_filter([$this->columnsSql(), $this->indexesSql()]);
        $sql = '';

        if ($tableSchema !== []) {
            $sql = 'CREATE TABLE `' . $this->name . '` (';
            $sql .= implode(', ', $tableSchema);
            $sql .= ');';
        }

        return $sql;
    }

    /**
     * Generates alter table statement
     */
    protected function alterTableSql(): string
    {
        $tableSchema = array_filter([$this->columnsSql(), $this->indexesSql(), $this->dropIndexesSql()]);
        $sql = '';

        if ($tableSchema !== []) {
            $sql = 'ALTER TABLE `' . $this->name . '` ';
            $sql .= implode(', ', $tableSchema);
            $sql .= ';';
        }

        return $sql;
    }

    /**
     * Prepares rename table statement
     */
    protected function renameTableSql(): string
    {
        return 'RENAME TABLE `' . $this->name . '` TO `' . $this->newName . '`;';
    }

    /**
     * Prepares drop table statement
     */
    protected function dropTableSql(): string
    {
        return 'DROP TABLE `' . $this->name . '`';
    }

    /**
     * Prepares columns statements for table
     */
    protected function columnsSql(): string
    {
        $sql = '';

        if ($this->columns) {
            $columns = [];

            foreach ($this->columns as $entry) {
                $columnString = '';

                if ($entry['action'] != Column::ADD_INDEX && $entry['action'] != Column::DROP_INDEX) {
                    $columnString .= ($entry['action'] ? $entry['action'] . ' COLUMN ' : '');
                    $columnString .= $this->composeColumn($entry['column'], $entry['action']);
                }

                if ($entry['column']->get('indexKey') && !$this->isSqliteAutoIncrement($entry['column'])) {
                    $this->indexKeys[$entry['column']->get('indexKey')][] = [
                        'columnName' => $entry['column']->get('name'),
                        'indexName' => $entry['column']->get('indexName'),
                    ];
                }

                if ($entry['column']->get('indexDrop')) {
                    $this->droppedIndexKeys[] = $entry['column']->get('indexDrop');
                }

                if ($columnString !== '' && $columnString !== '0') {
                    $columns[] = $columnString;
                }
            }

            $sql = implode(', ', $columns);
        }

        return $sql;
    }

    /**
     * Composes the column
     */
    protected function composeColumn(Column $column, ?string $action = null): string
    {
        // SQLite increments only an INTEGER PRIMARY KEY column, declared in the column itself
        if ($this->isSqliteAutoIncrement($column)) {
            return
                $this->columnAttrSql($column->get(Column::NAME), '`', '`') . ' INTEGER' .
                $this->columnAttrSql($column->get(Column::NULLABLE, $action), ' ') .
                $this->autoIncrementSql($column);
        }

        return
            $this->columnAttrSql($column->get(Column::NAME), '`', '`') .
            $this->columnAttrSql($column->get(Column::NEW_NAME), ' TO `', '`') .
            $this->columnAttrSql($column->get(Column::TYPE), ' ') .
            $this->columnAttrSql($column->get(Column::CONSTRAINT), '(', ')') .
            $this->columnAttrSql($column->get(Column::ATTRIBUTE), ' ') .
            $this->columnAttrSql($column->get(Column::NULLABLE, $action), ' ') .
            $this->columnAttrSql($column->get(Column::DEFAULT), ' DEFAULT ' . ($column->defaultQuoted() ? '\'' : ''), ($column->defaultQuoted() ? '\'' : '')) .
            $this->columnAttrSql($column->get(Column::COMMENT), ' COMMENT \'', '\'') .
            $this->columnAttrSql($column->get(Column::AFTER), ' AFTER `', '`') .
            $this->autoIncrementSql($column);
    }

    /**
     * Builds the auto-increment part of a column for the driver
     */
    protected function autoIncrementSql(Column $column): string
    {
        if ($column->get(Column::AUTO_INCREMENT) === null) {
            return '';
        }

        return match ($this->driver) {
            DatabaseType::SQLITE => ' PRIMARY KEY AUTOINCREMENT',
            default => ' AUTO_INCREMENT',
        };
    }

    /**
     * Tells whether the column is an auto-increment column of a SQLite table
     */
    protected function isSqliteAutoIncrement(Column $column): bool
    {
        return $this->driver === DatabaseType::SQLITE && $column->get(Column::AUTO_INCREMENT) !== null;
    }

    /**
     * Prepares column attributes
     * @param mixed $definition
     */
    protected function columnAttrSql($definition, string $before = '', string $after = ''): string
    {
        $sql = '';

        if (!is_null($definition)) {

            $sql .= $before . (is_array($definition) ? ("'" . implode("', '", $definition) . "'") : $definition) . $after;
        }

        return $sql;
    }

    /**
     * Prepares statement for primary key
     */
    protected function primaryKeysSql(): string
    {
        $sql = '';

        if (isset($this->indexKeys['primary'])) {
            $sql .= ($this->action === TableAction::ALTER ? 'ADD ' : '');

            $sql .= 'PRIMARY KEY (';

            foreach ($this->indexKeys['primary'] as $key => $primaryKey) {
                $sql .= '`' . $primaryKey['columnName'] . '`';
                $sql .= (array_key_last($this->indexKeys['primary']) != $key ? ', ' : '');
            }

            $sql .= ')';
        }

        return $sql;
    }

    /**
     * Prepares statement for index keys
     */
    protected function indexKeysSql(string $type): string
    {
        $sql = '';

        if (isset($this->indexKeys[$type])) {
            $indexes = [];

            foreach ($this->indexKeys[$type] as $indexKey) {
                $indexString = ($this->action === TableAction::ALTER ? 'ADD ' : '');
                $indexString .= strtoupper($type);
                $indexString .= ($indexKey['indexName'] ? ' `' . $indexKey['indexName'] . '`' : '');
                $indexString .= ' (`' . $indexKey['columnName'] . '`)';

                $indexes[] = $indexString;
            }

            $sql = implode(', ', $indexes);
        }

        return $sql;
    }

    /**
     * Builds a complete statement for index keys
     */
    protected function indexesSql(): string
    {
        $indexes = [
            $this->primaryKeysSql(),
            $this->indexKeysSql(Key::INDEX->value),
            $this->indexKeysSql(Key::UNIQUE->value),
            $this->indexKeysSql(Key::FULLTEXT->value),
            $this->indexKeysSql(Key::SPATIAL->value),
        ];

        return implode(', ', array_filter($indexes));
    }

    /**
     * Builds a statement for drop indexes
     */
    protected function dropIndexesSql(): string
    {
        $sql = '';

        if (!empty($this->droppedIndexKeys)) {
            $indexes = [];

            foreach ($this->droppedIndexKeys as $index) {
                $indexes[] = 'DROP INDEX `' . $index . '`';
            }

            $sql .= implode(', ', $indexes);
        }

        return $sql;
    }
}
