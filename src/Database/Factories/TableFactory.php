<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Factories;

use Quantum\Database\Contracts\SchemaDialectInterface;
use Quantum\Database\Schemas\Dialects\SqliteDialect;
use Quantum\Database\Schemas\Dialects\MysqlDialect;
use Quantum\Database\Schemas\Dialects\PgsqlDialect;
use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Enums\DatabaseType;
use Quantum\Database\Enums\TableAction;
use Quantum\Database\Schemas\Table;
use Quantum\Database\Database;
use Exception;

/**
 * Class TableFactory
 * @package Quantum\Database
 */
class TableFactory
{
    /**
     * The dialect that writes the table SQL of each database driver
     */
    public const DIALECTS = [
        DatabaseType::MYSQL => MysqlDialect::class,
        DatabaseType::SQLITE => SqliteDialect::class,
        DatabaseType::PGSQL => PgsqlDialect::class,
    ];

    /**
     * Creates new table
     * @throws DatabaseException
     */
    public function create(string $name): Table
    {
        if ($this->checkTableExists($name)) {
            throw DatabaseException::tableAlreadyExists($name);
        }

        return $this->createInstance($name)->setAction(TableAction::CREATE);
    }

    /**
     * Get the table
     * @throws DatabaseException
     */
    public function get(string $name): Table
    {
        if (!$this->checkTableExists($name)) {
            throw DatabaseException::tableDoesNotExists($name);
        }

        return $this->createInstance($name)->setAction(TableAction::ALTER);
    }

    /**
     * Renames the table
     * @throws DatabaseException
     */
    public function rename(string $oldName, string $newName): bool
    {
        if (!$this->checkTableExists($oldName)) {
            throw DatabaseException::tableDoesNotExists($oldName);
        }

        $this->createInstance($oldName)->setAction(TableAction::RENAME, ['newName' => $newName]);
        return true;
    }

    /**
     * Drops the table
     * @throws DatabaseException
     */
    public function drop(string $name): bool
    {
        if (!$this->checkTableExists($name)) {
            throw DatabaseException::tableDoesNotExists($name);
        }

        $this->createInstance($name)->setAction(TableAction::DROP);
        return true;
    }

    /**
     * Checks if the DB table exists
     * @throws DatabaseException
     */
    public function checkTableExists(string $name): bool
    {
        // outside the try: a driver without a dialect is reported, not taken for a missing table
        $table = $this->createDialect()->quote($name);

        try {
            Database::query('SELECT 1 FROM ' . $table);
        } catch (Exception) {
            return false;
        }

        return true;
    }

    /**
     * Creates new Table instance
     */
    private function createInstance(string $name): Table
    {
        return new Table($name, $this->createDialect());
    }

    /**
     * Creates the dialect of the database driver
     * @throws DatabaseException
     */
    private function createDialect(): SchemaDialectInterface
    {
        $driver = db()->getConfigs()['driver'] ?? DatabaseType::MYSQL;

        if (!isset(self::DIALECTS[$driver])) {
            throw DatabaseException::driverNotSupported($driver);
        }

        $dialect = self::DIALECTS[$driver];

        return new $dialect();
    }
}
