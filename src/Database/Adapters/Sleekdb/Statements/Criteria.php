<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Database\Adapters\Sleekdb\Statements;

use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Contracts\DbalInterface;
use Quantum\Database\Expression;

/**
 * Trait Criteria
 * @package Quantum\Database
 */
trait Criteria
{
    /**
     * @inheritDoc
     * @throws DatabaseException
     */
    public function criteria(string $column, string $operator, $value = null): DbalInterface
    {
        $this->criterias[] = $this->buildCondition($column, $operator, $value);

        return $this;
    }

    /**
     * @inheritDoc
     * @throws DatabaseException
     */
    public function criterias(...$criterias): DbalInterface
    {
        foreach ($criterias as $criteria) {
            // a condition may also be a traversable object, such as ArrayObject
            $criteria = [...$criteria];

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
     * @throws DatabaseException
     */
    public function having(string $column, string $operator, ?string $value = null): DbalInterface
    {
        if (!in_array($operator, $this->operators)) {
            throw DatabaseException::operatorNotSupported($operator);
        }

        $this->havings[] = [$column, $operator, $value];

        return $this;
    }

    /**
     * @inheritDoc
     * @throws DatabaseException
     */
    public function isNull(string $column): DbalInterface
    {
        return $this->criteria($column, '=', null);
    }

    /**
     * @inheritDoc
     * @throws DatabaseException
     */
    public function isNotNull(string $column): DbalInterface
    {
        return $this->criteria($column, '!=', null);
    }

    /**
     * Checks a condition and builds it the way SleekDB takes it
     * @param mixed $value
     * @return array{0: string, 1: string, 2: mixed}
     * @throws DatabaseException
     */
    private function buildCondition(string $column, string $operator, $value = null): array
    {
        if (!in_array($operator, $this->operators)) {
            throw DatabaseException::operatorNotSupported($operator);
        }

        if ($value instanceof Expression) {
            throw DatabaseException::expressionNotSupported('SleekDB');
        }

        return [$column, $operator, $this->sanitizeValue($value)];
    }

    /**
     * Adds one or more OR criteria as one nested list, which SleekDB reads as a condition in brackets
     * @param array<array{0: string, 1: string, 2: mixed}> $orCriterias
     * @return void
     * @throws DatabaseException
     */
    protected function orCriteria(array $orCriterias)
    {
        $group = [];

        foreach ($orCriterias as $criteria) {
            if ($group !== []) {
                $group[] = 'OR';
            }

            $group[] = $this->buildCondition(...$criteria);
        }

        $this->criterias[] = count($group) === 1 ? $group[0] : $group;
    }

    /**
     * @param mixed $value
     * @return mixed|string|null
     */
    protected function sanitizeValue($value)
    {
        $escapeMap = [
            '\\' => '\\\\',
            '.' => '\.',
            '^' => '\^',
            '$' => '\$',
            '*' => '\*',
            '+' => '\+',
            '?' => '\?',
            '(' => '\(',
            ')' => '\)',
            '[' => '\[',
            ']' => '\]',
            '{' => '\{',
            '}' => '\}',
            '|' => '\|',
        ];

        if (is_array($value)) {
            return array_map(fn ($v): mixed => is_string($v) ? strtr($v, $escapeMap) : $v, $value);
        }

        return is_string($value) ? strtr($value, $escapeMap) : $value;
    }
}
