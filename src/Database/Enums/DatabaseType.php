<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Enums;

/**
 * Enum DatabaseType
 * @package Quantum\Database
 */
enum DatabaseType: string
{
    case SLEEKDB = 'sleekdb';

    case MYSQL = 'mysql';

    case SQLITE = 'sqlite';

    case PGSQL = 'pgsql';
}
