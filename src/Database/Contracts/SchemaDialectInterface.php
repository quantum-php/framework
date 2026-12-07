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
     * Quotes a table, column or index name
     */
    public function quote(string $name): string;

    /**
     * Tells whether the database can run schema changes in a transaction, so they are rolled back when one fails
     */
    public function supportsSchemaTransactions(): bool;
}
