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
use Quantum\Database\Enums\Type;
use Quantum\Database\Enums\Key;

/**
 * Class PgsqlDialect
 * @package Quantum\Database
 *
 * Writes table statements for PostgreSQL
 */
class PgsqlDialect extends SchemaDialect
{
    /**
     * PostgreSQL's own types that take no size, so a MySQL size such as INTEGER(11) is left out
     */
    private const SIZELESS_TYPES = ['INTEGER', 'DOUBLE PRECISION', 'BYTEA'];

    /**
     * @inheritDoc
     */
    public function createTable(Table $table): array
    {
        return [
            ...parent::createTable($table),
            ...$this->commentStatements($table),
        ];
    }

    /**
     * @inheritDoc
     */
    public function alterTable(Table $table): array
    {
        return [
            ...parent::alterTable($table),
            ...$this->commentStatements($table),
        ];
    }

    /**
     * PostgreSQL takes RENAME COLUMN only in a statement of its own; the other changes keep their order around it
     */
    protected function alterTableStatements(Table $table, array $changes): array
    {
        // the checks of the modified columns go first, so a modified enum can get its new one
        $drops = array_map(fn (string $name): string => 'DROP CONSTRAINT ' . $this->quote($name), $table->getDroppedChecks());
        $changes = [...$drops, ...$changes];
        $statements = [];
        $together = [];

        foreach ($changes as $change) {
            if (!str_starts_with($change, Column::RENAME . ' COLUMN ')) {
                $together[] = $change;
                continue;
            }

            $statements = [
                ...$statements,
                ...parent::alterTableStatements($table, $together),
                ...parent::alterTableStatements($table, [$change]),
            ];
            $together = [];
        }

        return [...$statements, ...parent::alterTableStatements($table, $together)];
    }

    /**
     * @inheritDoc
     */
    protected function quote(string $name): string
    {
        return '"' . $name . '"';
    }

    /**
     * @inheritDoc
     */
    public function tableExistsSql(): string
    {
        // every schema of the search_path, as for a name written without a schema
        return "SELECT 1 FROM information_schema.tables WHERE table_schema = ANY (current_schemas(false)) AND table_name = ? AND table_type = 'BASE TABLE'";
    }

    /**
     * @inheritDoc
     */
    public function indexExistsSql(): ?string
    {
        // to_regclass() reads each name as the DROP INDEX statement will: quoted, through the search_path
        return 'SELECT 1 FROM pg_index WHERE indrelid = to_regclass(quote_ident(?)) AND indexrelid = to_regclass(quote_ident(?))';
    }

    /**
     * PostgreSQL drops the indexes of a dropped column itself
     */
    public function columnIndexesSql(): ?string
    {
        return null;
    }

    /**
     * PostgreSQL keeps the checks of a column when its type changes
     */
    public function columnChecksSql(): ?string
    {
        // the enum check on this column alone, by its enum_ name (see checkSql()): a check written by hand stays
        return 'SELECT c.conname AS name FROM pg_constraint c JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = c.conkey[1] '
            . "WHERE c.conrelid = to_regclass(quote_ident(?)) AND c.contype = 'c' AND cardinality(c.conkey) = 1 AND a.attname = ? "
            . "AND c.conname LIKE 'enum\\_%'";
    }

    /**
     * PostgreSQL has no MODIFY: a changed column gets its type, NOT NULL and default each in an ALTER COLUMN of its own,
     * and an enum its check in an ADD of its own, since its checks were dropped (see Table::getDroppedChecks()).
     * Unlike MySQL's MODIFY, it removes neither the default nor the identity of the column.
     * @throws DatabaseException
     */
    protected function changedColumnSql(Column $column, string $action): string
    {
        if ($action !== Column::MODIFY) {
            return parent::changedColumnSql($column, $action);
        }

        $alter = 'ALTER COLUMN ' . $this->quote((string) $column->get(Column::NAME));
        $changes = [
            $alter . ' TYPE' . $this->typeSql($column),
            $alter . ($column->get(Column::NULLABLE) === 'NOT NULL' ? ' SET NOT NULL' : ' DROP NOT NULL'),
        ];

        $default = $this->defaultSql($column);

        if ($default !== null) {
            $changes[] = $alter . ' SET DEFAULT ' . $default;
        }

        $check = $this->checkSql($column);

        if ($check !== null) {
            $changes[] = 'ADD ' . $check;
        }

        return implode(', ', $changes);
    }

    /**
     * @inheritDoc
     */
    protected function autoIncrementColumn(Column $column, ?string $action): string
    {
        return $this->plainColumnSql($column, $action) . ' GENERATED BY DEFAULT AS IDENTITY';
    }

    /**
     * PostgreSQL has its own names for some types, no size on integers, and no attributes such as UNSIGNED
     */
    protected function portableType(Type $type, Column $column): string
    {
        return match ($type) {
            Type::TINYINT, Type::SMALLINT, Type::YEAR => 'SMALLINT',
            Type::MEDIUMINT => 'INTEGER',
            Type::INT => 'INT',
            Type::BIGINT => 'BIGINT',
            Type::FLOAT => 'FLOAT',
            Type::DOUBLE => 'DOUBLE PRECISION',
            Type::BOOL => 'BOOLEAN',
            Type::TINYTEXT, Type::TEXT, Type::MEDIUMTEXT, Type::LONGTEXT => 'TEXT',
            Type::BINARY, Type::VARBINARY, Type::BLOB => 'BYTEA',
            // with its precision of fractional seconds, such as TIMESTAMP(3)
            Type::DATETIME => 'TIMESTAMP' . $this->size($column),
            // with a CHECK on its values, see checkSql()
            Type::ENUM => 'VARCHAR(255)',
            Type::DECIMAL, Type::CHAR, Type::VARCHAR, Type::DATE, Type::TIME, Type::TIMESTAMP, Type::JSON,
            Type::GEOMETRY => $this->nativeType($column),
        };
    }

    /**
     * @inheritDoc
     */
    protected function nativeType(Column $column): string
    {
        $name = (string) $column->get(Column::TYPE);

        return in_array($name, self::SIZELESS_TYPES, true) ? $name : parent::nativeType($column);
    }

    /**
     * PostgreSQL has no FULLTEXT or SPATIAL keys of MySQL's kind
     */
    protected function supportedKeyTypes(): array
    {
        return [Key::PRIMARY, Key::INDEX, Key::UNIQUE];
    }

    /**
     * PostgreSQL has no INDEX or UNIQUE keys inside CREATE TABLE: they get their own CREATE INDEX statements
     */
    protected function tableKeyTypes(): array
    {
        return [Key::PRIMARY];
    }

    /**
     * Builds a COMMENT ON COLUMN statement for each column with a comment
     * @return array<int, string>
     */
    private function commentStatements(Table $table): array
    {
        $statements = [];

        foreach ($table->getColumns() as $entry) {
            $comment = $entry['column']->get(Column::COMMENT);

            if ($comment !== null) {
                // the comments run after the changes, so a renamed column has its new name by then
                $name = $entry['column']->get($entry['action'] === Column::RENAME ? Column::NEW_NAME : Column::NAME);

                $statements[] = 'COMMENT ON COLUMN ' . $this->quote($table->getName()) . '.' . $this->quote($name)
                    . ' IS ' . $this->quoteValue($comment) . ';';
            }
        }

        return $statements;
    }
}
