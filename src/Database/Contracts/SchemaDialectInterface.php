<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Contracts;

use Quantum\Database\Schemas\Table;

/**
 * Interface SchemaDialectInterface
 * @package Quantum\Database
 *
 * Writes the SQL statements of a table for one database
 */
interface SchemaDialectInterface
{
    /**
     * Builds the statements that create the table, in the order they run
     * @return array<int, string>
     */
    public function createTable(Table $table): array;

    /**
     * Builds the statements that change the table, in the order they run
     * @return array<int, string>
     */
    public function alterTable(Table $table): array;

    /**
     * Builds the statement that renames the table
     */
    public function renameTable(Table $table): string;

    /**
     * Builds the statement that drops the table
     */
    public function dropTable(Table $table): string;

    /**
     * Builds the query that finds a table, not a view, by its exact name, given as the only parameter
     */
    public function tableExistsSql(): string;

    /**
     * Builds the query that finds an index of a table, given the table and the index name as parameters.
     * Null when the statement that drops an index names its table, so the database checks it itself
     */
    public function indexExistsSql(): ?string;

    /**
     * Builds the query that finds the names (`name`) of the indexes that use a column, given the table and the column
     * as parameters. Null when the database handles them itself when the column is dropped
     */
    public function columnIndexesSql(): ?string;

    /**
     * Builds the query that finds the names (`name`) of the CHECK constraints the schema builder wrote on a column for an
     * enum, given the table and the column as parameters, so a modified column loses the check of what it was. Checks
     * written by hand are not found. Null when the schema builder writes no checks the database keeps through a change
     * of the column
     */
    public function columnChecksSql(): ?string;

    /**
     * Tells whether the database can run schema changes in a transaction, so they are rolled back when one fails
     */
    public function supportsSchemaTransactions(): bool;
}
