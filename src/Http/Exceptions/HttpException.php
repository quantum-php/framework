<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Http\Exceptions;

use Quantum\App\Exceptions\BaseException;
use Quantum\Http\Enums\ExceptionMessages;

/**
 * Class HttpException
 * @package Quantum\Http
 * @codeCoverageIgnore
 */
class HttpException extends BaseException
{
    public static function invalidJsonpCallback(): self
    {
        return new self(
            ExceptionMessages::INVALID_JSONP_CALLBACK,
            E_WARNING
        );
    }
}
