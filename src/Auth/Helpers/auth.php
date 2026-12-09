<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

use Quantum\Service\Exceptions\ServiceException;
use Quantum\Config\Exceptions\ConfigException;
use Quantum\Auth\Exceptions\AuthException;
use Quantum\App\Exceptions\BaseException;
use Quantum\Auth\Factories\AuthFactory;
use Quantum\Di\Exceptions\DiException;
use Quantum\Auth\Enums\AuthType;
use Quantum\Auth\Auth;

/**
 * Gets the Auth handler
 * @throws AuthException|ConfigException|ServiceException|BaseException|DiException|ReflectionException
 */
function auth(AuthType|string|null $adapter = null): Auth
{
    return AuthFactory::get($adapter);
}
