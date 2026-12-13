<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Session\Enums;

/**
 * Enum SessionType
 * @package Quantum\Session
 */
enum SessionType: string
{
    case NATIVE = 'native';

    case DATABASE = 'database';
}
