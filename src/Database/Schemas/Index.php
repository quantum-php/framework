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
final class Index
{
    /**
     * @param array<int, string> $columns
     */
    public function __construct(
        private readonly Key $type,
        private readonly array $columns,
        private readonly ?string $name = null,
    ) {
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
