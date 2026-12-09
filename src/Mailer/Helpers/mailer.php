<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

use Quantum\Config\Exceptions\ConfigException;
use Quantum\Mailer\Factories\MailerFactory;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Mailer\Enums\MailerType;
use Quantum\Mailer\Mailer;

/**
 * @throws BaseException
 * @throws ConfigException
 * @throws DiException
 * @throws ReflectionException
 */
function mailer(MailerType|string|null $adapter = null): Mailer
{
    return MailerFactory::get($adapter);
}
