<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Cors\Exceptions;

use Quantum\App\Exceptions\BaseException;
use Quantum\Cors\Enums\ExceptionMessages;

/**
 * Class CorsException
 * @package Quantum\Cors
 */
class CorsException extends BaseException
{
    public static function credentialsWithAnyOrigin(): self
    {
        return new self(
            ExceptionMessages::CREDENTIALS_WITH_ANY_ORIGIN,
            E_ERROR
        );
    }
}
