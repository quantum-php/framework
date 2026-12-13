<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Router;

use Quantum\Router\Exceptions\RouteException;
use InvalidArgumentException;
use Closure;

/**
 * Class Route
 * @internal Framework routing descriptor.
 * @package Quantum\Router
 */
final class Route
{
    /**
     * @var array<string>
     */
    protected array $methods;

    protected string $pattern;

    protected ?string $controller;

    protected ?string $action;

    protected ?Closure $closure;

    /**
     * @var string|null
     */
    protected ?string $name = null;

    /**
     * @var string|null
     */
    protected ?string $module = null;

    /**
     * @var array<int|string, mixed>|null
     */
    protected ?array $middlewares = null;

    /**
     * @var string|null
     */
    protected ?string $group = null;

    /**
     * @var string|null
     */
    protected ?string $prefix = null;

    /**
     * @var array{enabled: bool, ttl: int|null}|null
     */
    protected ?array $cache = null;

    /**
     * @var array<string, int>|null
     */
    protected ?array $rateLimit = null;

    /**
     * CSRF verification set on the route; null when the route does not set it
     */
    protected ?bool $csrf = null;

    /**
     * @var string|null
     */
    protected ?string $compiledPattern = null;

    /**
     * @var list<string>
     */
    protected array $paramNames = [];

    /**
     * @param array<string> $methods
     * @param string $pattern
     * @param string|null $controller
     * @param string|null $action
     * @param Closure|null $closure
     * @throws RouteException
     */
    public function __construct(
        array $methods,
        string $pattern,
        ?string $controller,
        ?string $action,
        ?Closure $closure = null
    ) {
        if ($methods === []) {
            throw RouteException::noHttpMethods();
        }

        $this->methods = array_map(strtoupper(...), $methods);
        $this->pattern = $pattern;

        if ($closure !== null) {
            if ($controller !== null || $action !== null) {
                throw RouteException::closureWithController();
            }
        } else {
            if ($controller === null || $action === null || $action === '') {
                throw RouteException::incompleteControllerRoute();
            }
        }

        $this->controller = $controller;
        $this->action = $action;
        $this->closure = $closure;

    }

    /**
     * Check whether this route is handled by a closure.
     */
    public function isClosure(): bool
    {
        return $this->closure !== null;
    }

    /**
     * Configure response caching settings for this route.
     * @return $this
     */
    public function cache(bool $enabled, ?int $ttl = null): self
    {
        $this->cache = [
            'enabled' => $enabled,
            'ttl' => $ttl,
        ];

        return $this;
    }

    /**
     * Return caching configuration for this route.
     * @return array{enabled: bool, ttl: int|null}|null
     */
    public function getCache(): ?array
    {
        return $this->cache;
    }

    /**
     * Switch CSRF verification on or off for this route.
     * @return $this
     */
    public function csrf(bool $enabled = true): self
    {
        $this->csrf = $enabled;

        return $this;
    }

    /**
     * Return the CSRF verification set on this route, or null when it is not set.
     */
    public function getCsrf(): ?bool
    {
        return $this->csrf;
    }

    /**
     * Configure rate limiting settings for this route.
     * @return $this
     */
    public function rateLimit(int $limit, int $interval): self
    {
        if ($limit <= 0) {
            throw new InvalidArgumentException('Invalid parameter $limit: must be greater than 0.');
        }

        if ($interval <= 0) {
            throw new InvalidArgumentException('Invalid parameter $interval: must be greater than 0.');
        }

        $this->rateLimit = [
            'limit' => $limit,
            'interval' => $interval,
        ];

        return $this;
    }

    /**
     * Return rate limit configuration for this route.
     * @return array<string, int>|null
     */
    public function getRateLimit(): ?array
    {
        return $this->rateLimit;
    }

    /**
     * Store compiled regex pattern and param names for this route.
     * @param list<string> $paramNames
     * @return $this
     */
    public function setCompiled(string $pattern, array $paramNames): self
    {
        $this->compiledPattern = $pattern;
        $this->paramNames = $paramNames;
        return $this;
    }

    /**
     * Return compiled regex pattern if set.
     * @return string|null
     */
    public function getCompiledPattern(): ?string
    {
        return $this->compiledPattern;
    }

    /**
     * Return param names of the compiled pattern.
     * @return list<string>
     */
    public function getParamNames(): array
    {
        return $this->paramNames;
    }

    /**
     * Assign group name to this route.
     * @return $this
     */
    public function group(?string $group): self
    {
        $this->group = $group;
        return $this;
    }

    /**
     * Return group name.
     * @return string|null
     */
    public function getGroup(): ?string
    {
        return $this->group;
    }

    /**
     * Return URL prefix.
     * @return $this
     */
    public function prefix(?string $prefix): self
    {
        $this->prefix = ($prefix !== null && $prefix !== '') ? trim($prefix, '/') : null;
        return $this;
    }

    /**
     * Return URL prefix.
     * @return string|null
     */
    public function getPrefix(): ?string
    {
        return $this->prefix;
    }

    /**
     * Assign unique route name.
     * @return $this
     */
    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Add middleware(s) with group-aware stacking order.
     * @param array<string> $middlewares
     * @return $this
     */
    public function addMiddlewares(array $middlewares): self
    {
        if (empty($this->middlewares)) {
            $this->middlewares = $middlewares;
        } else {
            $middlewares = array_reverse($middlewares);

            foreach ($middlewares as $middleware) {
                array_unshift($this->middlewares, $middleware);
            }
        }

        return $this;
    }

    /**
     * Assign module name to this route.
     * @return $this
     */
    public function module(?string $module): self
    {
        $this->module = $module;
        return $this;
    }

    /**
     * Check whether HTTP method is allowed for this route.
     */
    public function allowsMethod(string $method): bool
    {
        return in_array(strtoupper($method), $this->methods, true);
    }

    /**
     * Return allowed HTTP methods.
     * @return array<string>
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    /**
     * Return route pattern string.
     */
    public function getPattern(): string
    {
        return $this->pattern;
    }

    /**
     * Return route closure handler if defined.
     */
    public function getClosure(): ?Closure
    {
        return $this->closure;
    }

    /**
     * Return controller class name.
     */
    public function getController(): ?string
    {
        return $this->controller;
    }

    /**
     * Return controller action name.
     */
    public function getAction(): ?string
    {
        return $this->action;
    }

    /**
     * Return route name.
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Return middleware list.
     * @return array<int|string, mixed>|null
     */
    public function getMiddlewares(): ?array
    {
        return $this->middlewares;
    }

    /**
     * Return middleware list.
     */
    public function getModule(): ?string
    {
        return $this->module;
    }

    /**
     * Export route definition as array.
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'methods' => $this->methods,
            'route' => $this->pattern,
            'controller' => $this->controller,
            'action' => $this->action,
            'middlewares' => $this->middlewares,
            'name' => $this->name,
            'module' => $this->module,
            'group' => $this->group,
            'prefix' => $this->prefix,
            'cache' => $this->cache,
            'rateLimit' => $this->rateLimit,
            'csrf' => $this->csrf,
        ];
    }
}
