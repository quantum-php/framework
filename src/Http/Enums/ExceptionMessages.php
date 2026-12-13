<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Http\Enums;

use Quantum\App\Enums\ExceptionMessages as BaseExceptionMessages;

/**
 * Class ExceptionMessages
 * @package Quantum\Http
 */
final class ExceptionMessages extends BaseExceptionMessages
{
    public const INVALID_JSONP_CALLBACK = 'The JSONP callback is not a valid JavaScript function name';
}
