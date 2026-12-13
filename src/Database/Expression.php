<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database;

/**
 * Class Expression
 *
 * A raw SQL expression used as a criteria value, made by `db()->expression('NOW()')`.
 * The expression is added to the query as written, never bound as a parameter,
 * so it must never contain user input.
 *
 * @package Quantum\Database
 */
final readonly class Expression
{
    private string $expression;

    public function __construct(string $expression)
    {
        $this->expression = $expression;
    }

    /**
     * Gets the raw SQL expression
     */
    public function getExpression(): string
    {
        return $this->expression;
    }
}
