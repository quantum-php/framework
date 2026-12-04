<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Cors\Enums;

use Quantum\App\Enums\ExceptionMessages as BaseExceptionMessages;

/**
 * Class ExceptionMessages
 * @package Quantum\Cors
 */
final class ExceptionMessages extends BaseExceptionMessages
{
    public const OPTION_NOT_SUPPORTED = 'The CORS option `{%1}` is not supported.';
}
