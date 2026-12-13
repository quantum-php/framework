<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Environment\Traits;

use Quantum\Environment\Enums\Env;

/**
 * Trait AppEnvTrait
 * @package Quantum\Environment
 */
trait AppEnvTrait
{
    /**
     * Gets the app current environment
     */
    public function getAppEnv(): string
    {
        return $this->appEnv ?? Env::PRODUCTION->value;
    }

    public function isProduction(): bool
    {
        return $this->getAppEnv() === Env::PRODUCTION->value;
    }

    public function isStaging(): bool
    {
        return $this->getAppEnv() === Env::STAGING->value;
    }

    public function isDevelopment(): bool
    {
        return $this->getAppEnv() === Env::DEVELOPMENT->value;
    }

    public function isTesting(): bool
    {
        return $this->getAppEnv() === Env::TESTING->value;
    }

    public function isLocal(): bool
    {
        return $this->getAppEnv() === Env::LOCAL->value;
    }
}
