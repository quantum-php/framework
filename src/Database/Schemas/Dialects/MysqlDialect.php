<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Schemas\Dialects;

use Quantum\Database\Schemas\Column;

/**
 * Class MysqlDialect
 * @package Quantum\Database
 *
 * Writes table statements for MySQL
 */
class MysqlDialect extends SchemaDialect
{
    /**
     * @inheritDoc
     */
    protected function quote(string $name): string
    {
        return '`' . $name . '`';
    }

    /**
     * @inheritDoc
     */
    protected function autoIncrementColumn(Column $column, ?string $action): string
    {
        return $this->plainColumnSql($column, $action) . ' AUTO_INCREMENT';
    }
}
