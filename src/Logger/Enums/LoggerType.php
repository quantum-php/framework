<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Logger\Enums;

/**
 * Enum LoggerType
 * @package Quantum\Logger
 */
enum LoggerType: string
{
    case SINGLE = 'single';

    case DAILY = 'daily';

    case MESSAGE = 'message';
}
