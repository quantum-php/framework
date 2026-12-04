<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Cors;

use Quantum\Config\Exceptions\ConfigException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Config\Config;
use Quantum\Http\Response;
use Quantum\Http\Request;
use Quantum\Config\Setup;
use ReflectionException;

/**
 * Class Cors
 *
 * Sets the Cross-Origin Resource Sharing headers of a response from the `cors` config.
 * A config with none of the option keys is a map of header names to values, set on every response as before.
 *
 * @package Quantum\Cors
 */
class Cors
{
    private const OPTIONS = [
        'allowed_origins',
        'allowed_methods',
        'allowed_headers',
        'exposed_headers',
        'max_age',
        'supports_credentials',
    ];

    private const WILDCARD = '*';

    /**
     * @throws ConfigException|DiException|ReflectionException
     */
    public function apply(Request $request, Response $response, Config $config): void
    {
        if (!$config->has('cors')) {
            $config->import(new Setup('config', 'cors', defaultFile: __DIR__ . DS . 'config' . DS . 'cors.php'));
        }

        $cors = (array) $config->get('cors');

        if (!$this->hasOptions($cors)) {
            $this->applyHeaderMap($response, $cors);
            return;
        }

        // Credentials for every website would let any of them read the user's data, so '*' never sends them
        $credentials = (bool) ($cors['supports_credentials'] ?? false) && !$this->allowsAnyOrigin($cors);

        // The answer depends on the Origin unless every origin gets the same one, so caches must keep them apart
        if (!$this->allowsAnyOrigin($cors)) {
            $this->addVary($response);
        }

        $origin = $request->getHeader('Origin');

        if (!$this->isAllowedOrigin($origin, $cors)) {
            return;
        }

        $this->applyOrigin($response, $origin, $cors, $credentials);

        if ($this->isPreflight($request)) {
            $this->applyPreflight($request, $response, $cors, $credentials);
        } else {
            $this->setList($response, 'Access-Control-Expose-Headers', $this->exposedHeaders($cors, $credentials));
        }
    }

    /**
     * @param array<mixed> $cors
     */
    private function hasOptions(array $cors): bool
    {
        return array_intersect(self::OPTIONS, array_keys($cors)) !== [];
    }

    /**
     * @param array<mixed> $cors
     */
    private function applyHeaderMap(Response $response, array $cors): void
    {
        foreach ($cors as $key => $value) {
            $response->setHeader((string) $key, (string) $value);
        }
    }

    /**
     * @param array<mixed> $cors
     */
    private function isAllowedOrigin(?string $origin, array $cors): bool
    {
        // '*' answers every request the same way, with or without an Origin, so caches can share the answer
        return $this->allowsAnyOrigin($cors) || ($origin !== null && in_array($origin, $this->list($cors, 'allowed_origins'), true));
    }

    /**
     * @param array<mixed> $cors
     */
    private function allowsAnyOrigin(array $cors): bool
    {
        return in_array(self::WILDCARD, $this->list($cors, 'allowed_origins'), true);
    }

    /**
     * @param array<mixed> $cors
     */
    private function applyOrigin(Response $response, ?string $origin, array $cors, bool $credentials): void
    {
        $response->setHeader('Access-Control-Allow-Origin', $this->allowsAnyOrigin($cors) ? self::WILDCARD : (string) $origin);

        if ($credentials) {
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
        }
    }

    /**
     * @param array<mixed> $cors
     */
    private function applyPreflight(Request $request, Response $response, array $cors, bool $credentials): void
    {
        $this->setList($response, 'Access-Control-Allow-Methods', $this->allowed(
            $request,
            $response,
            $this->list($cors, 'allowed_methods'),
            'Access-Control-Request-Method',
            $credentials
        ));

        $this->setList($response, 'Access-Control-Allow-Headers', $this->allowed(
            $request,
            $response,
            $this->list($cors, 'allowed_headers'),
            'Access-Control-Request-Headers',
            true
        ));

        if (isset($cors['max_age'])) {
            $response->setHeader('Access-Control-Max-Age', (string) $cors['max_age']);
        }
    }

    /**
     * Sends the requested value back for '*' when a wildcard would not do: browsers read '*' literally
     * in a request with credentials, and '*' in Access-Control-Allow-Headers never covers Authorization.
     * The answer then depends on that request header, so caches must keep them apart.
     * @param array<string> $allowed
     * @return array<string>
     */
    private function allowed(Request $request, Response $response, array $allowed, string $requestHeader, bool $reflectWildcard): array
    {
        if ($reflectWildcard && in_array(self::WILDCARD, $allowed, true)) {
            $this->addVary($response, $requestHeader);
            $requested = $request->getHeader($requestHeader);

            return $requested !== null ? [$requested] : [];
        }

        return $allowed;
    }

    /**
     * Browsers read '*' as a header named '*' when credentials are sent, so it is left out then
     * @param array<mixed> $cors
     * @return array<string>
     */
    private function exposedHeaders(array $cors, bool $credentials): array
    {
        $headers = $this->list($cors, 'exposed_headers');

        return $credentials ? array_values(array_diff($headers, [self::WILDCARD])) : $headers;
    }

    private function isPreflight(Request $request): bool
    {
        return $request->isMethod('OPTIONS') && $request->hasHeader('Access-Control-Request-Method');
    }

    private function addVary(Response $response, string $name = 'Origin'): void
    {
        $vary = $response->getHeader('Vary');

        $response->setHeader('Vary', $vary === null || $vary === '' ? $name : $vary . ', ' . $name);
    }

    /**
     * @param array<string> $values
     */
    private function setList(Response $response, string $header, array $values): void
    {
        if ($values !== []) {
            $response->setHeader($header, implode(', ', $values));
        }
    }

    /**
     * @param array<mixed> $cors
     * @return array<string>
     */
    private function list(array $cors, string $key): array
    {
        return array_map(strval(...), array_values((array) ($cors[$key] ?? [])));
    }
}
