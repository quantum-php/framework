<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Schemas;

use Quantum\Database\Contracts\SchemaDialectInterface;
use Quantum\Migration\Exceptions\MigrationException;
use Quantum\Database\Schemas\Dialects\MysqlDialect;
use Quantum\Database\Exceptions\DatabaseException;
use Quantum\App\Exceptions\BaseException;
use Quantum\Database\Enums\TableAction;
use Quantum\Database\Enums\Type;
use Quantum\Database\Enums\Key;
use Quantum\Database\Database;

/**
 * Class Table
 * @package Quantum\Database
 *
 * @method self nullable(bool $indeed = true)
 * @method self default($value, bool $quoted = true)
 * @method self defaultQuoted()
 * @method self attribute(?string $value)
 * @method self comment(?string $value)
 */
class Table
{
    /**
     * The longest index name: PostgreSQL's limit, the lowest of the supported databases
     */
    private const MAX_INDEX_NAME_LENGTH = 63;

    private readonly string $name;

    /**
     * Writes the SQL of the table for its database
     */
    private readonly SchemaDialectInterface $dialect;

    private string $newName = '';

    private ?TableAction $action = null;

    /**
     * @var array<int, array{column: Column, action: string|null}>
     */
    private array $columns = [];

    /**
     * The primary key: one key over all its columns
     */
    private ?Index $primaryKey = null;

    /**
     * The keys other than the primary key, in the order they were added
     * @var array<int, Index>
     */
    private array $indexes = [];

    /**
     * The names of the indexes to drop
     * @var array<int, string>
     */
    private array $droppedIndexes = [];

    /**
     * The names of the checks to drop, found when the table is saved
     * @var array<int, string>
     */
    private array $droppedChecks = [];

    /**
     * Table constructor.
     */
    public function __construct(string $name, ?SchemaDialectInterface $dialect = null)
    {
        $this->name = $name;
        $this->dialect = $dialect ?? new MysqlDialect();
    }

    /**
     * Gets the table name
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Gets the new name of a renamed table
     */
    public function getNewName(): string
    {
        return $this->newName;
    }

    /**
     * Gets the columns with the action on each
     * @return array<int, array{column: Column, action: string|null}>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * Gets the keys of the table, the primary key first: one key over all its columns
     * @return array<int, Index>
     */
    public function getIndexes(): array
    {
        return $this->primaryKey === null ? $this->indexes : [$this->primaryKey, ...$this->indexes];
    }

    /**
     * Gets the names of the indexes to drop
     * @return array<int, string>
     */
    public function getDroppedIndexes(): array
    {
        return $this->droppedIndexes;
    }

    /**
     * Gets the names of the checks of the modified columns to drop, found when the table is saved
     * @return array<int, string>
     */
    public function getDroppedChecks(): array
    {
        return $this->droppedChecks;
    }

    /**
     * Table destructor
     * Saves the data before object goes out of scope
     * @throws DatabaseException
     */
    public function __destruct()
    {
        $this->save();
    }

    /**
     * Renames the table
     */
    public function renameTo(string $newName): Table
    {
        $this->newName = $newName;
        return $this;
    }

    /**
     * Sets an action on a table to be performed
     * @param array<string, mixed> $data
     */
    public function setAction(TableAction $action, ?array $data = null): Table
    {
        $this->action = $action;

        if ($data) {
            $key = key($data);
            $this->$key = $data[$key];
        }

        return $this;
    }

    /**
     * Adds column to the table
     * @param mixed $constraint
     */
    public function addColumn(string $name, Type|string $type, $constraint = null): Table
    {
        $this->columns[] = [
            'column' => new Column($name, $type, $constraint),
            'action' => $this->action === TableAction::ALTER ? Column::ADD : null,
        ];

        return $this;
    }

    /**
     * Modifies the column
     * @param mixed $constraint
     */
    public function modifyColumn(string $name, Type|string $type, $constraint = null): Table
    {
        if ($this->action === TableAction::ALTER) {
            $this->columns[] = [
                'column' => new Column($name, $type, $constraint),
                'action' => Column::MODIFY,
            ];
        }

        return $this;
    }

    /**
     * Renames the column name
     */
    public function renameColumn(string $oldName, string $newName): void
    {
        if ($this->action === TableAction::ALTER) {
            $this->columns[] = [
                'column' => (new Column($oldName))->renameTo($newName),
                'action' => Column::RENAME,
            ];
        }
    }

    /**
     * Drops the column
     */
    public function dropColumn(string $name): void
    {
        if ($this->action === TableAction::ALTER) {
            $this->columns[] = [
                'column' => new Column($name),
                'action' => Column::DROP,
            ];
        }
    }

    /**
     * Adds an index over one column or over several, in the given order, to a new or a changed table
     * @param string|array<int, string> $columns
     * @throws DatabaseException
     */
    public function addIndex(string|array $columns, Key $indexType, ?string $indexName = null): void
    {
        // only the order of the columns counts, not the keys of the list
        $columns = array_values((array) $columns);

        if ($columns === []) {
            throw DatabaseException::methodNotSupported('addIndex() without columns', static::class);
        }

        if (count(array_unique($columns)) !== count($columns)) {
            throw DatabaseException::methodNotSupported('addIndex() with a column listed twice', static::class);
        }

        if (in_array($this->action, [TableAction::CREATE, TableAction::ALTER], true)) {
            $this->addKey($indexType, $columns, $indexName);
        }
    }

    /**
     * Drops the column index
     */
    public function dropIndex(string $indexName): void
    {
        if ($this->action === TableAction::ALTER) {
            $this->droppedIndexes[] = $indexName;
        }
    }

    /**
     * Makes the last column auto incremental, and a new column its primary key;
     * a modified column keeps the keys it has, as with MySQL's MODIFY
     */
    public function autoIncrement(): Table
    {
        $key = $this->columnKey();
        $this->columns[$key]['column']->autoIncrement();

        return $this->columns[$key]['action'] === Column::MODIFY ? $this : $this->primary();
    }

    /**
     * Adds the last column to the primary key
     */
    public function primary(): Table
    {
        $this->addKey(Key::PRIMARY, [$this->lastColumnName()]);
        return $this;
    }

    /**
     * Adds an index over the last column
     */
    public function index(?string $name = null): Table
    {
        $this->addKey(Key::INDEX, [$this->lastColumnName()], $name);
        return $this;
    }

    /**
     * Adds a unique key over the last column
     */
    public function unique(?string $name = null): Table
    {
        $this->addKey(Key::UNIQUE, [$this->lastColumnName()], $name);
        return $this;
    }

    /**
     * Adds a fulltext key over the last column
     */
    public function fulltext(?string $name = null): Table
    {
        $this->addKey(Key::FULLTEXT, [$this->lastColumnName()], $name);
        return $this;
    }

    /**
     * Adds a spatial key over the last column
     */
    public function spatial(?string $name = null): Table
    {
        $this->addKey(Key::SPATIAL, [$this->lastColumnName()], $name);
        return $this;
    }

    /**
     * Adds columns after specified one
     */
    public function after(string $columnName): Table
    {
        $this->columns[$this->columnKey()]['column']->after($columnName);
        return $this;
    }

    /**
     * Gets the generated query
     */
    public function getSql(): string
    {
        return implode(' ', $this->getStatements());
    }

    /**
     * Gets the statements of the action, in the order they run. Saving may add some that need the database to be
     * known: on SQLite, the drops of the indexes that use a dropped column, and on PostgreSQL, the drops of the checks
     * of a modified column
     * @return array<int, string>
     */
    public function getStatements(): array
    {
        return match ($this->action) {
            TableAction::CREATE => $this->dialect->createTable($this),
            TableAction::ALTER => $this->dialect->alterTable($this),
            TableAction::RENAME => [$this->dialect->renameTable($this)],
            TableAction::DROP => [$this->dialect->dropTable($this)],
            null => [],
        };
    }

    /**
     * Allows to call methods of Column class
     * @param array<mixed>|null $arguments
     * @return $this
     * @throws BaseException
     */
    public function __call(string $method, ?array $arguments)
    {
        if (!method_exists(Column::class, $method)) {
            throw MigrationException::methodNotSupported($method, Column::class);
        }

        $this->columns[$this->columnKey()]['column']->{$method}(...$arguments);
        return $this;
    }

    /**
     * Saves the query
     * @throws DatabaseException
     */
    private function save(): void
    {
        $this->dropIndexesOfDroppedColumns();
        $this->dropChecksOfModifiedColumns();

        $statements = $this->getStatements();

        if ($statements === []) {
            return;
        }

        $this->validateDroppedIndexes();

        // inside a transaction the caller opened, the statements are part of it
        if ($this->dialect->supportsSchemaTransactions() && !Database::inTransaction()) {
            // all statements or none: a failed CREATE INDEX does not leave the new table behind
            Database::transaction(fn () => $this->execute($statements));
            return;
        }

        $this->execute($statements);
    }

    /**
     * Drops the indexes that use a dropped column, where the database does not do it itself
     */
    private function dropIndexesOfDroppedColumns(): void
    {
        $sql = $this->dialect->columnIndexesSql();

        if ($sql === null) {
            return;
        }

        foreach ($this->columns as $position => $entry) {
            $name = (string) $entry['column']->get(Column::NAME);

            if ($entry['action'] !== Column::DROP || $this->isNamedBefore($position, $name)) {
                continue;
            }

            $indexes = array_column(Database::query($sql, [$this->name, $name]), 'name');

            foreach ($indexes as $index) {
                // the migration may drop it already; the database reads names in any case
                if (!in_array(strtolower($index), array_map(strtolower(...), $this->droppedIndexes), true)) {
                    $this->droppedIndexes[] = $index;
                }
            }
        }
    }

    /**
     * Drops the checks on a modified column alone, where the database keeps them through a change of its type
     * @throws DatabaseException
     */
    private function dropChecksOfModifiedColumns(): void
    {
        $sql = $this->dialect->columnChecksSql();

        if ($sql === null) {
            return;
        }

        foreach ($this->columns as $position => $entry) {
            if ($entry['action'] !== Column::MODIFY) {
                continue;
            }

            $name = (string) $entry['column']->get(Column::NAME);

            // its checks would be looked up on another column, or on none, and the old one would stay
            if ($this->isNamedBefore($position, $name)) {
                throw DatabaseException::methodNotSupported('modifyColumn() on a column renamed or added in the same change', $this->dialect::class);
            }

            $checks = array_column(Database::query($sql, [$this->name, $name]), 'name');
            $this->droppedChecks = array_values(array_unique([...$this->droppedChecks, ...$checks]));
        }
    }

    /**
     * Tells whether the change gives the name to a column, by adding or renaming one, before the given position.
     * The database is asked before the change runs, so it would answer for the column that has the name then
     */
    private function isNamedBefore(int $position, string $name): bool
    {
        foreach (array_slice($this->columns, 0, $position) as $entry) {
            $given = match ($entry['action']) {
                Column::ADD => $entry['column']->get(Column::NAME),
                Column::RENAME => $entry['column']->get(Column::NEW_NAME),
                default => null,
            };

            if ($given !== null && strcasecmp((string) $given, $name) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks that the indexes to drop are this table's, where the database would drop them by name alone
     * @throws DatabaseException
     */
    private function validateDroppedIndexes(): void
    {
        $sql = $this->dialect->indexExistsSql();

        if ($sql === null) {
            return;
        }

        foreach ($this->droppedIndexes as $index) {
            if (Database::query($sql, [$this->name, $index]) === []) {
                throw DatabaseException::notFound('Index on table ' . $this->name, $index);
            }
        }
    }

    /**
     * Runs the statements one by one
     * @param array<int, string> $statements
     */
    private function execute(array $statements): void
    {
        // one statement per call: a prepared query runs only the first of several statements
        foreach ($statements as $statement) {
            Database::execute($statement);
        }
    }

    /**
     * Checks if column exists on a table
     * @throws DatabaseException
     */
    private function checkColumnExists(string $columnName): bool
    {
        $columnIndex = null;

        $columns = Database::fetchColumns($this->name);

        foreach ($columns as $index => $column) {
            if ($columnName == $column) {
                $columnIndex = $index;
                break;
            }
        }

        return !is_null($columnIndex);
    }

    /**
     * Adds a key over columns: they join the one primary key, any other key is an index of its own
     * @param array<int, string> $columns
     */
    private function addKey(Key $type, array $columns, ?string $name = null): void
    {
        if ($type !== Key::PRIMARY) {
            // an empty name counts as no name
            $index = new Index($type, $columns, $name ?: $this->defaultIndexName($type, $columns));

            // the same key asked for twice is one index: a second one with the same name would fail
            foreach ($this->indexes as $existing) {
                // compared strictly, so the names '1' and '01' stay two
                if ([$existing->getType(), $existing->getColumns(), $existing->getName()] === [$type, $columns, $index->getName()]) {
                    return;
                }
            }

            $this->indexes[] = $index;

            return;
        }

        $primaryColumns = $this->primaryKey?->getColumns() ?? [];
        $newColumns = array_diff($columns, $primaryColumns);

        if ($newColumns !== []) {
            $this->primaryKey = new Index(Key::PRIMARY, [...$primaryColumns, ...array_values($newColumns)]);
        }
    }

    /**
     * Builds the default index name, <table>_<columns>_<type>, the same on every database.
     * Index names are shared by the whole database on SQLite and PostgreSQL, so the name includes the table.
     * A name over the limit keeps its start and ends with a short hash of the full name.
     * @param array<int, string> $columns
     */
    private function defaultIndexName(Key $type, array $columns): string
    {
        $name = $this->name . '_' . implode('_', $columns) . '_' . $type->value;

        if (strlen($name) <= self::MAX_INDEX_NAME_LENGTH) {
            return $name;
        }

        $hash = substr(sha1($name), 0, 8);

        $length = self::MAX_INDEX_NAME_LENGTH - strlen($hash) - 1;

        // whole characters only, up to that many bytes; the mbstring polyfill has no mb_strcut()
        $start = mb_substr($name, 0, $length);

        while (strlen($start) > $length) {
            $start = mb_substr($start, 0, -1);
        }

        return $start . '_' . $hash;
    }

    /**
     * Gets the name of the last added column
     */
    private function lastColumnName(): string
    {
        return (string) $this->columns[$this->columnKey()]['column']->get(Column::NAME);
    }

    /**
     * Gets the column key
     */
    private function columnKey(): int
    {
        return (int) array_key_last($this->columns);
    }
}
