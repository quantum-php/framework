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

    protected const PARAM_TYPES = [
        ':alpha' => '[a-zA-Z]',
        ':num' => '[0-9]',
        ':any' => '[^\/]',
    ];

    /**
     * Ends a param or token capture at a slash or the end of the URI, so it never runs into the next segment.
     * An empty optional capture passes where it starts a segment (after a slash or at the start).
     */
    protected const SEGMENT_END = '(?:(?=\/|$)|(?<![^\/]))';

    /**
     * Route tokens the router knows, with the characters each one matches.
     */
    protected const TOKENS = [
        '@lang' => '[a-zA-Z]',
    ];

    /**
     * @var array<string, mixed>
     */
    protected array $tokens = [];

    /**
     * @var array<string, mixed>
     */
    protected array $params = [];

    /**
     * Check whether the given URI matches the route pattern and store extracted params.
     * @param Route $route
     * @param string $uri
     * @return bool
     * @throws RouteException
     */
    public function match(Route $route, string $uri): bool
    {
        [$pattern, $segmentParams] = $this->compile($route);

        $requestUri = urldecode(parse_url($uri, PHP_URL_PATH) ?: '');

        if (!preg_match('/^' . $this->escape($pattern) . '$/u', $requestUri, $matches)) {
            $this->params = [];
            $this->tokens = [];
            return false;
        }

        $this->params = $this->extractParams($matches, $segmentParams);
        $this->tokens = $this->extractTokens($matches, $segmentParams);

        return true;
    }

    /**
     * Compile route pattern into regex and param metadata.
     * @param Route $route
     * @return array{0: string, 1: list<array<string, mixed>>}
     * @throws RouteException
     */
    public function compile(Route $route): array
    {
        $segments = explode('/', trim($route->getPattern(), '/'));

        $pattern = '(\/)?';
        $params = [];

        $lastIndex = array_key_last($segments);

        foreach ($segments as $index => $segment) {
            $segmentParam = isset(static::TOKENS[$segment])
                ? $this->getTokenParam($segment, $index, $lastIndex)
                : $this->getSegmentParam($segment, $index, $lastIndex);

            if ($segmentParam !== []) {
                $this->checkParamName($params, $segmentParam['name']);

                $params[] = $segmentParam;

                $pattern = $this->normalizePattern(
                    $pattern,
                    $segmentParam,
                    $index,
                    $lastIndex
                );
            } else {
                if ($index === $lastIndex) {
                    $pattern .= $segment . '(\/)?';
                } else {
                    $pattern .= $segment . '(\/)';
                }
            }
        }

        return [$pattern, $params];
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
     * Return the token values from the last match operation.
     * @return array<string, mixed>
     */
    public function getTokens(): array
    {
        return $this->tokens;
    }

    /**
     * Build the final named parameter map from regex matches and param metadata.
     *
     * @param array<int|string, string> $matches PCRE match array from preg_match (named captures)
     * @param list<array<string, mixed>> $segmentParams
     * @return array<string, mixed>
     */
    protected function extractParams(array $matches, array $segmentParams): array
    {
        $result = [];

        foreach ($segmentParams as $param) {
            if (isset($param['token'])) {
                continue;
            }

            $name = $param['name'];
            if (!isset($matches[$name]) || $matches[$name] === '') {
                $result[$name] = null;
            } else {
                $result[$name] = $matches[$name];
            }
        }

        return $result;
    }

    /**
     * Build the token value map from regex matches and param metadata.
     * @param array<int|string, string> $matches PCRE match array from preg_match (named captures)
     * @param list<array<string, mixed>> $segmentParams
     * @return array<string, mixed>
     */
    protected function extractTokens(array $matches, array $segmentParams): array
    {
        $result = [];

        foreach ($segmentParams as $param) {
            if (isset($param['token'])) {
                $result[$param['token']] = $matches[$param['name']];
            }
        }

        return $result;
    }

    /**
     * Build the definition of a token segment such as `@lang`.
     * @return array{name: string, pattern: string, token: string}
     */
    protected function getTokenParam(string $segment, int $index, int $lastIndex): array
    {
        $token = substr($segment, 1);

        $name = '_token_' . $token;

        $pattern = '(?<' . $name . '>' . static::TOKENS[$segment] . '+)' . static::SEGMENT_END;

        return [
            'name' => $name,
            'pattern' => $index === $lastIndex ? $this->lastSeparator($index) . $pattern : $pattern . '(\/)',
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

        $pattern .= static::SEGMENT_END;

        if (isset($match[5]) && $match[5] === '?') {
            $pattern = ($index === $lastIndex ? '(\/)?' . $pattern : $pattern . '(\/)?');
        } else {
            $pattern = ($index === $lastIndex ? $this->lastSeparator($index) . $pattern : $pattern . '(\/)');
        }

        return [
            'name' => $name,
            'pattern' => $pattern,
        ];
    }

    /**
     * Separator before a required last segment: optional when it is the only segment,
     * because the request URI has no leading slash.
     */
    protected function lastSeparator(int $index): string
    {
        return $index === 0 ? '(\/)?' : '(\/)';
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
                throw RouteException::paramNameNotAvailable(isset($param['token']) ? '@' . $param['token'] : $name);
            }
        }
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
            if (mb_substr($routePattern, -5) === '(\/)?') {
                $routePattern = mb_substr($routePattern, 0, -5);
            } elseif (mb_substr($routePattern, -4) === '(\/)') {
                $routePattern = mb_substr($routePattern, 0, -4);
            }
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
