<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Adapters\Idiorm\Statements;

use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Adapters\Idiorm\IdiormPatch;
use Quantum\Database\Contracts\DbalInterface;
use Quantum\App\Exceptions\BaseException;
use Quantum\Database\Expression;
use Stringable;

/**
 * Trait Criteria
 * @package Quantum\Database
 */
trait Criteria
{
    /**
     * @inheritDoc
     * @throws DatabaseException|BaseException
     */
    public function criteria(string $column, string $operator, $value = null): DbalInterface
    {
        if (!array_key_exists($operator, $this->operators)) {
            throw DatabaseException::operatorNotSupported($operator);
        }

        $this->addCriteria($column, $operator, $value, $this->operators[$operator]);
        return $this;
    }

    /**
     * @inheritDoc
     * @throws DatabaseException|BaseException
     */
    public function criterias(...$criterias): DbalInterface
    {
        foreach ($criterias as $criteria) {
            // a condition may be given with named arguments in any order, so its column decides, not its first item
            if (is_array($criteria['column'] ?? reset($criteria))) {
                $this->orCriteria($criteria);
            } else {
                $this->criteria(...$criteria);
            }
        }

        return $this;
    }

    /**
     * @inheritDoc
     * @throws DatabaseException|BaseException
     */
    public function having(string $column, string $operator, ?string $value = null): DbalInterface
    {
        if (!array_key_exists($operator, $this->operators)) {
            throw DatabaseException::operatorNotSupported($operator);
        }

        $func = $this->operators[$operator];
        $this->getOrmModel()->$func($column, $value);
        return $this;
    }

    /**
     * @inheritDoc
     * @throws DatabaseException|BaseException
     */
    public function isNull(string $column): DbalInterface
    {
        $this->getOrmModel()->where_null($column);
        return $this;
    }

    /**
     * @inheritDoc
     * @throws DatabaseException|BaseException
     */
    public function isNotNull(string $column): DbalInterface
    {
        $this->getOrmModel()->where_not_null($column);
        return $this;
    }

    /**
     * Adds Criteria
     * @param mixed $value
     * @return void
     * @throws DatabaseException|BaseException
     */
    protected function addCriteria(string $column, string $operator, $value, ?string $func = null)
    {
        if ($operator === '#=#') {
            $this->getOrmModel()->where_raw($this->quoteColumnName($column) . ' = ' . $this->quoteColumnName($value));
        } elseif ($value instanceof Expression) {
            $this->getOrmModel()->where_raw($this->quoteColumnName($column) . ' ' . $operator . ' ' . $value->getExpression());
        } else {
            $this->validateArrayValue($operator, $value);
            $this->getOrmModel()->$func($column, is_array($value) ? array_values($value) : $value);
        }
    }

    /**
     * Checks that an array value is used only with the IN and NOT IN operators, and that each item is a single value
     * @param mixed $value
     * @throws DatabaseException
     */
    private function validateArrayValue(string $operator, $value): void
    {
        if (!is_array($value)) {
            return;
        }

        if (!in_array($operator, ['IN', 'NOT IN'], true)) {
            throw DatabaseException::arrayValueNotSupported($operator);
        }

        foreach ($value as $item) {
            if ($item !== null && !is_scalar($item) && !$item instanceof Stringable) {
                throw DatabaseException::listItemNotSupported($operator, get_debug_type($item));
            }
        }
    }

    /**
     * Quotes a name written into the SQL, which must be a column name: `column` or `table.column`
     * @param mixed $name
     * @throws DatabaseException|BaseException
     */
    private function quoteColumnName($name): string
    {
        if (!is_string($name) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?\z/', $name)) {
            throw DatabaseException::invalidColumnName(is_string($name) ? $name : get_debug_type($name));
        }

        return IdiormPatch::getInstance()->use($this->getOrmModel())->quoteIdentifier($name);
    }

    /**
     * Adds one or more OR criteria in brackets
     * @param array<array{0: string, 1: string, 2?: mixed}> $orCriterias
     * @return void
     * @throws DatabaseException|BaseException
     */
    protected function orCriteria(array $orCriterias)
    {
        $clauses = [];
        $params = [];

        foreach ($orCriterias as $criteria) {
            if (!array_key_exists($criteria[1], $this->operators)) {
                throw DatabaseException::operatorNotSupported($criteria[1]);
            }

            $clauses[] = $this->orCondition($criteria[0], $criteria[1], $criteria[2] ?? null, $params);
        }

        $this->getOrmModel()->where_raw('(' . implode(' OR ', $clauses) . ')', $params);
    }

    /**
     * Builds one condition of an OR group and adds the values it binds
     * @param mixed $column
     * @param mixed $value
     * @param array<int, mixed> $params
     * @throws DatabaseException|BaseException
     */
    private function orCondition($column, string $operator, $value, array &$params): string
    {
        $columnName = $this->quoteColumnName($column);

        if ($operator === '#=#') {
            return $columnName . ' = ' . $this->quoteColumnName($value);
        }

        if ($operator === 'NULL' || $operator === 'NOT NULL') {
            return $columnName . ' IS ' . $operator;
        }

        if ($value instanceof Expression) {
            return $columnName . ' ' . $operator . ' ' . $value->getExpression();
        }

        $this->validateArrayValue($operator, $value);

        if (is_array($value)) {
            array_push($params, ...array_values($value));

            return $columnName . ' ' . $operator . ' (' . implode(', ', array_fill(0, count($value), '?')) . ')';
        }

        $params[] = $value;

        return $columnName . ' ' . $operator . ' ?';
    }
}
