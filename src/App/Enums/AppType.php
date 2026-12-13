<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Enums;

/**
 * Enum AppType
 * @package Quantum\App
 */
enum AppType: string
{
    case WEB = 'web';

    case CONSOLE = 'console';
}
