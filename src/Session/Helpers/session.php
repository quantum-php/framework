<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

use Quantum\Session\Factories\SessionFactory;
use Quantum\Config\Exceptions\ConfigException;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Session\Enums\SessionType;
use Quantum\Session\Session;

/**
 * @throws ConfigException|BaseException|DiException|ReflectionException
 */
function session(SessionType|string|null $adapter = null): Session
{
    return SessionFactory::get($adapter);
}
