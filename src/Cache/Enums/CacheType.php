<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Cache\Enums;

/**
 * Enum CacheType
 * @package Quantum\Cache
 */
enum CacheType: string
{
    case FILE = 'file';

    case DATABASE = 'database';

    case MEMCACHED = 'memcached';

    case REDIS = 'redis';
}
