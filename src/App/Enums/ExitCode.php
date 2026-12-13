<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Enums;

/**
 * Enum ExitCode
 * @package Quantum\App
 */
enum ExitCode: int
{
    case SUCCESS = 0;

    case FAILURE = 1;

    case INVALID = 2;
}
