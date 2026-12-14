<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Exceptions;

use Quantum\Database\Enums\ExceptionMessages;
use Quantum\App\Exceptions\BaseException;

/**
 * Class DatabaseException
 * @package Quantum\Database
 */
class DatabaseException extends BaseException
{
    public static function incorrectConfig(): self
    {
        return new self(
            ExceptionMessages::INCORRECT_CONFIG,
            E_ERROR
        );
    }

    public static function operatorNotSupported(string $operator): self
    {
        return new self(
            _message(ExceptionMessages::NOT_SUPPORTED_OPERATOR, [$operator]),
            E_WARNING
        );
    }

    public static function arrayValueNotSupported(string $operator): self
    {
        return new self(
            _message(ExceptionMessages::ARRAY_VALUE_NOT_SUPPORTED, [$operator]),
            E_WARNING
        );
    }

    public static function listItemNotSupported(string $operator, string $type): self
    {
        return new self(
            _message(ExceptionMessages::LIST_ITEM_NOT_SUPPORTED, [$operator, $type]),
            E_WARNING
        );
    }

    public static function expressionNotSupported(string $adapter): self
    {
        return new self(
            _message(ExceptionMessages::EXPRESSION_NOT_SUPPORTED, [$adapter]),
            E_WARNING
        );
    }

    public static function invalidColumnName(string $name): self
    {
        return new self(
            _message(ExceptionMessages::INVALID_COLUMN_NAME, [$name]),
            E_WARNING
        );
    }

    public static function tableAlreadyExists(string $name): self
    {
        return new self(
            _message(ExceptionMessages::TABLE_ALREADY_EXISTS, $name),
            E_ERROR
        );
    }

    public static function tableDoesNotExists(string $name): self
    {
        return new self(
            _message(ExceptionMessages::TABLE_NOT_EXISTS, $name),
            E_ERROR
        );
    }
}
