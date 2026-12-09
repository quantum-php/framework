<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Auth\Enums;

/**
 * Enum AuthType
 * @package Quantum\Auth
 */
enum AuthType: string
{
    case SESSION = 'session';

    case JWT = 'jwt';
}
