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
    public static function optionNotSupported(string $name): self
    {
        return new self(
            _message(ExceptionMessages::OPTION_NOT_SUPPORTED, [$name]),
            E_ERROR
        );
    }
}
