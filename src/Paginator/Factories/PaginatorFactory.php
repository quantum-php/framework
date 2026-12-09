<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Paginator\Factories;

use Quantum\Paginator\Exceptions\PaginatorException;
use Quantum\Paginator\Adapters\ModelPaginator;
use Quantum\Paginator\Adapters\ArrayPaginator;
use Quantum\Paginator\Enums\PaginatorType;
use Quantum\App\Exceptions\BaseException;
use Quantum\Paginator\Paginator;

/**
 * Class PaginatorFactory
 * @package Quantum\Paginator
 */
class PaginatorFactory
{
    /**
     * Supported adapters
     */
    public const ADAPTERS = [
        PaginatorType::ARRAY->value => ArrayPaginator::class,
        PaginatorType::MODEL->value => ModelPaginator::class,
    ];

    /**
     * Required parameters for each adapter type.
     */
    public const REQUIRED_PARAMS = [
        PaginatorType::ARRAY->value => ['items'],
        PaginatorType::MODEL->value => ['model'],
    ];

    /**
     * Default parameters applied to all adapters.
     */
    public const DEFAULT_PARAMS = [
        'perPage' => 10,
        'page' => 1,
    ];

    /**
     * Creates a new paginator instance using the selected adapter type.
     * @param array<string, mixed> $params
     * @throws BaseException
     * @throws PaginatorException
     */
    public static function create(PaginatorType $type, array $params): Paginator
    {
        self::validateRequiredParams($type, $params);

        $adapterClass = self::ADAPTERS[$type->value];

        $constructorArgs = self::buildConstructorArgs($type, $params);

        $adapter = new $adapterClass(...$constructorArgs);

        return new Paginator($adapter);
    }

    /**
     * Validates that all required parameters are present.
     * @param array<string, mixed> $params
     * @throws PaginatorException
     */
    private static function validateRequiredParams(PaginatorType $type, array $params): void
    {
        $missing = array_diff(self::REQUIRED_PARAMS[$type->value], array_keys($params));

        if ($missing !== []) {
            throw PaginatorException::missingRequiredParams($type->value, $missing[0]);
        }
    }

    /**
     * Builds the list of arguments in the correct order for adapter instantiation.
     * @param array<string, mixed> $params
     * @return array<mixed>
     */
    private static function buildConstructorArgs(PaginatorType $type, array $params): array
    {
        $params = array_merge(self::DEFAULT_PARAMS, $params);

        $args = [];

        foreach (self::REQUIRED_PARAMS[$type->value] as $key) {
            $args[] = $params[$key];
        }

        foreach (array_keys(self::DEFAULT_PARAMS) as $key) {
            $args[] = $params[$key];
        }

        return $args;
    }
}
