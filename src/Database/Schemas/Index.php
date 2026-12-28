<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Schemas;

use Quantum\Database\Enums\Key;

/**
 * Class Index
 * @package Quantum\Database
 *
 * A key of a table: its type, its columns and its name. The primary key has no name.
 */
final readonly class Index
{
    /**
     * The longest index name: PostgreSQL's limit, the lowest of the supported databases
     */
    private const MAX_NAME_LENGTH = 63;

    /**
     * @param array<int, string> $columns
     */
    public function __construct(
        private Key $type,
        private array $columns,
        private ?string $name = null,
    ) {
    }

    /**
     * Builds the default index name, <table>_<columns>_<type>, the same on every database.
     * Index names are shared by the whole database on SQLite and PostgreSQL, so the name includes the table.
     * A name over the limit keeps its start and ends with a short hash of the full name.
     * @internal Used by Table for an index added without a name.
     * @param array<int, string> $columns
     */
    public static function defaultName(string $table, Key $type, array $columns): string
    {
        $name = $table . '_' . implode('_', $columns) . '_' . $type->value;

        if (strlen($name) <= self::MAX_NAME_LENGTH) {
            return $name;
        }

        $hash = substr(sha1($name), 0, 8);

        $length = self::MAX_NAME_LENGTH - strlen($hash) - 1;

        // whole characters only, up to that many bytes; the mbstring polyfill has no mb_strcut()
        $start = mb_substr($name, 0, $length);

        while (strlen($start) > $length) {
            $start = mb_substr($start, 0, -1);
        }

        return $start . '_' . $hash;
    }

    /**
     * Gets the key type
     */
    public function getType(): Key
    {
        return $this->type;
    }

    /**
     * Gets the columns, in key order
     * @return array<int, string>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * Gets the index name, null for the primary key
     */
    public function getName(): ?string
    {
        return $this->name;
    }
}
