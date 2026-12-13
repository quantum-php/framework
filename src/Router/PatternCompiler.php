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
 * Class PatternCompiler
 * @internal Compiles and matches route patterns against request URIs.
 * @package Quantum\Router
 */
class PatternCompiler
{
    protected const VALID_PARAM_NAME_PATTERN = '/^[a-zA-Z]+$/';

    protected const TOKEN_GROUP_PREFIX = '_token_';

    protected const PARAM_TYPES = [
        ':alpha' => '[a-zA-Z]',
        ':num' => '[0-9]',
        ':any' => '[^\/]',
    ];

    /**
     * @var array<string, mixed>
     */
    protected array $params = [];

    /**
     * @var array<string, string|null>
     */
    protected array $tokens = [];

    /**
     * @var array<string, RouteToken>
     */
    protected array $routeTokens = [];

    /**
     * @throws RouteException
     */
    public function __construct(RouteToken ...$routeTokens)
    {
        foreach ($routeTokens as $routeToken) {
            if (isset($this->routeTokens[$routeToken->getName()])) {
                throw RouteException::paramNameNotAvailable($routeToken->getName());
            }

            $this->routeTokens[$routeToken->getName()] = $routeToken;
        }
    }

    /**
     * Check whether the given URI matches the route pattern and store extracted params.
     * @param Route $route
     * @param string $uri
     * @return bool
     * @throws RouteException
     */
    public function match(Route $route, string $uri): bool
    {
        $pattern = $route->getCompiledPattern();

        if ($pattern === null) {
            throw RouteException::routeNotCompiled($route->getPattern());
        }

        // parse_url() reads `//en` as a host, so a path is only cut at its query or fragment
        $path = str_starts_with($uri, '/') ? substr($uri, 0, strcspn($uri, '?#')) : parse_url($uri, PHP_URL_PATH);

        $requestUri = urldecode($path ?: '');

        // unmatched groups are kept as null, so an optional token that is absent is still reported
        if (!preg_match('/^' . $this->escape($pattern) . '$/u', $requestUri, $matches, PREG_UNMATCHED_AS_NULL)) {
            $this->params = [];
            $this->tokens = [];
            return false;
        }

        $this->params = $this->extractParams($matches, $route->getParamNames());
        $this->tokens = $this->extractTokens($matches);

        return true;
    }

    /**
     * Compile route pattern into regex and param names.
     * @param Route $route
     * @return array{0: string, 1: list<string>}
     * @throws RouteException
     */
    public function compile(Route $route): array
    {
        $segments = explode('/', trim($route->getPattern(), '/'));

        $pattern = '(\/)?';
        $params = [];

        $lastIndex = array_key_last($segments);

        foreach ($segments as $index => $segment) {
            $optional = str_ends_with($segment, '?');
            $token = $optional ? substr($segment, 0, -1) : $segment;

            $segmentParam = isset($this->routeTokens[$token])
                ? $this->getTokenParam($token, $optional, $index, $lastIndex)
                : $this->getSegmentParam($segment, $index, $lastIndex);

            if ($segmentParam !== []) {
                $this->checkParamName($params, $segmentParam['name']);

                $params[] = $segmentParam;

                $pattern = isset($segmentParam['token']) && $optional && $index !== $lastIndex
                    ? $this->insertOptionalToken($pattern, $segmentParam['pattern'])
                    : $this->normalizePattern($pattern, $segmentParam, $index, $lastIndex);
            } else {
                if ($index === $lastIndex) {
                    $pattern .= $segment . '(\/)?';
                } else {
                    $pattern .= $segment . '(\/)';
                }
            }
        }

        $paramNames = array_column(array_filter($params, fn (array $param): bool => !isset($param['token'])), 'name');

        return [$pattern, $paramNames];
    }

    /**
     * Return the extracted parameters from the last match operation.
     * @return array<string, mixed>
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * Return the route token values from the last match operation, keyed by token name without the `@`.
     * @return array<string, string|null>
     */
    public function getTokens(): array
    {
        return $this->tokens;
    }

    /**
     * Build the final named parameter map from regex matches and param names.
     *
     * @param array<int|string, string|null> $matches PCRE match array from preg_match (named captures)
     * @param list<string> $paramNames
     * @return array<string, mixed>
     */
    protected function extractParams(array $matches, array $paramNames): array
    {
        $result = [];

        foreach ($paramNames as $name) {
            if (!isset($matches[$name]) || $matches[$name] === '') {
                $result[$name] = null;
            } else {
                $result[$name] = $matches[$name];
            }
        }

        return $result;
    }

    /**
     * Build the token value map from the regex matches of token groups.
     * @param array<int|string, string|null> $matches PCRE match array from preg_match (named captures)
     * @return array<string, string|null>
     */
    protected function extractTokens(array $matches): array
    {
        $result = [];

        foreach ($matches as $group => $value) {
            if (is_string($group) && str_starts_with($group, static::TOKEN_GROUP_PREFIX)) {
                $result[substr($group, strlen(static::TOKEN_GROUP_PREFIX))] = $value === '' ? null : $value;
            }
        }

        return $result;
    }

    /**
     * Build the definition of a route token segment such as `@lang` or `@lang?`: it matches only the token's values.
     * An optional token that is not the last segment gets only its value here; insertOptionalToken() places it.
     * @return array{name: string, pattern: string, token: string}
     */
    protected function getTokenParam(string $token, bool $optional, int $index, int $lastIndex): array
    {
        $name = static::TOKEN_GROUP_PREFIX . substr($token, 1);

        // match() strips one level of backslashes, so the quoted values are escaped once more
        $values = array_map(fn (string $value): string => addslashes(preg_quote($value)), $this->routeTokens[$token]->getSupported());

        // a value is always a whole URL segment: it starts after a slash or at the start of the URL and ends at a slash
        // or the end of the URL, so `/en/7` matches but `/en7` and `/abcen` do not
        $pattern = '(?<=^|\/)(?<' . $name . '>' . ($values === [] ? '(?!)' : implode('|', $values)) . ')(?=\/|$)';

        if (!$optional) {
            $pattern = $index === $lastIndex ? '(\/)' . $pattern : $pattern . '(\/)';
        } elseif ($index === $lastIndex) {
            $pattern = '(?:(\/)' . $pattern . '|(\/))?';
        }

        return [
            'name' => $name,
            'pattern' => $pattern,
            'token' => $token,
        ];
    }

    /**
     * Detect and build parameter definition for a single route segment if present.
     * @param string $segment
     * @param int $index
     * @param int $lastIndex
     * @return array<string, mixed>
     * @throws RouteException
     */
    protected function getSegmentParam(string $segment, int $index, int $lastIndex): array
    {
        foreach (static::PARAM_TYPES as $type => $expr) {
            if (preg_match('/\[(.*=)*(' . $type . ')(:([0-9]+))*\](\?)?/', $segment, $match)) {
                return $this->getParamPattern($match, $expr, $index, $lastIndex);
            }
        }

        return [];
    }

    /**
     * Generate the regex pattern and name for a matched parameter segment.
     * @param array<string> $match
     * @return array{name: string, pattern: string}
     * @throws RouteException
     */
    protected function getParamPattern(array $match, string $expr, int $index, int $lastIndex): array
    {
        $name = $this->getParamName($match, $index);

        $pattern = '(?<' . $name . '>' . $expr;

        if (isset($match[4]) && is_numeric($match[4])) {
            $pattern .= (isset($match[5]) && $match[5] === '?')
                ? '{0,' . $match[4] . '})'
                : '{' . $match[4] . '})';
        } else {
            $pattern .= (isset($match[5]) && $match[5] === '?')
                ? '*)'
                : '+)';
        }

        if (isset($match[5]) && $match[5] === '?') {
            $pattern = ($index === $lastIndex ? '(\/)?' . $pattern : $pattern . '(\/)?');
        } else {
            $pattern = ($index === $lastIndex ? '(\/)' . $pattern : $pattern . '(\/)');
        }

        return [
            'name' => $name,
            'pattern' => $pattern,
        ];
    }

    /**
     * Resolve and validate the parameter name from a segment match.
     * @param array<string> $match
     * @throws RouteException
     */
    protected function getParamName(array $match, int $index): string
    {
        $name = $match[1] ? rtrim($match[1], '=') : null;

        if ($name === null) {
            return '_segment' . $index;
        }

        if (!preg_match(static::VALID_PARAM_NAME_PATTERN, $name)) {
            throw RouteException::paramNameNotValid();
        }

        return $name;
    }

    /**
     * Ensure the parameter name is unique within the route pattern.
     * @param array<string, mixed>|list<array<string, mixed>> $params
     * @throws RouteException
     */
    protected function checkParamName(array $params, string $name): void
    {
        foreach ($params as $param) {
            if ($param['name'] === $name) {
                throw RouteException::paramNameNotAvailable($param['token'] ?? $name);
            }
        }
    }

    /**
     * Insert an optional token that is not the last segment in front of the slash the route regex ends with.
     * Left out, the token leaves the regex as it is for the route without it; given, it adds a slash and its value.
     * The value starts after a slash or at the start of the URL, so `/abc/en` matches but `/abcen` does not.
     */
    protected function insertOptionalToken(string $routePattern, string $tokenPattern): string
    {
        $withoutSeparator = $this->withoutTrailingSeparator($routePattern);
        $separator = substr($routePattern, strlen($withoutSeparator));

        return $withoutSeparator . '(?:(?:(\/)|^)' . $tokenPattern . ')?' . $separator;
    }

    /**
     * Remove the slash the route regex ends with, `(\/)?` or `(\/)`.
     */
    protected function withoutTrailingSeparator(string $routePattern): string
    {
        if (str_ends_with($routePattern, '(\/)?')) {
            return substr($routePattern, 0, -5);
        }

        if (str_ends_with($routePattern, '(\/)')) {
            return substr($routePattern, 0, -4);
        }

        return $routePattern;
    }

    /**
     * Adjust the accumulated route regex before appending the last segment pattern.
     * @param array<string, mixed> $segmentParam
     */
    protected function normalizePattern(
        string $routePattern,
        array $segmentParam,
        int $index,
        int $lastIndex
    ): string {
        if ($index === $lastIndex) {
            $routePattern = $this->withoutTrailingSeparator($routePattern);
        }

        return $routePattern . $segmentParam['pattern'];
    }

    /**
     * Escape forward slashes in a regex fragment safely.
     */
    protected function escape(string $str): string
    {
        return str_replace('/', '\/', stripslashes($str));
    }
}
