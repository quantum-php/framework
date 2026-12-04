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
    public const CREDENTIALS_WITH_ANY_ORIGIN = 'The CORS config cannot combine `*` in `allowed_origins` with `supports_credentials`; list the allowed origins.';
}
