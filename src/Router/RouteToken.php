<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Router;

use Quantum\Router\Exceptions\RouteException;

/**
 * Class RouteToken
 * @internal A framework-owned route segment, such as `@lang`, and the values it supports.
 * @package Quantum\Router
 */
final readonly class RouteToken
{
    // \z rejects a final newline; 25 letters keep the regex group name within PCRE's 32 characters
    private const VALID_NAME_PATTERN = '/^@[a-zA-Z]{1,25}\z/';

    private string $name;

    /**
     * @var list<string>
     */
    private array $supported;

    /**
     * @param array<mixed> $supported
     * @throws RouteException
     */
    public function __construct(string $name, array $supported)
    {
        if (!preg_match(self::VALID_NAME_PATTERN, $name)) {
            throw RouteException::tokenNameNotValid($name);
        }

        foreach ($supported as $value) {
            if (!is_string($value) || $value === '' || str_contains($value, '/')) {
                throw RouteException::tokenSupportedNotValid($name);
            }
        }

        $this->name = $name;
        $this->supported = array_values($supported);
    }

    /**
     * Return the token as written in a route, such as `@lang`.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Return the values the token matches in a URL.
     * @return list<string>
     */
    public function getSupported(): array
    {
        return $this->supported;
    }
}
