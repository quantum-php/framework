<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Environment;

use Quantum\Environment\Contracts\EnvironmentInterface;
use Quantum\Environment\Exceptions\EnvException;
use Quantum\Environment\Traits\AppEnvTrait;
use Dotenv\Exception\InvalidFileException;
use Quantum\Environment\Traits\WriteTrait;
use Quantum\Environment\Traits\ReadTrait;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Environment\Enums\Env;
use Quantum\App\App;
use Dotenv\Dotenv;

/**
 * Class Environment
 * @package Quantum\Environment
 * @uses Dotenv
 */
class Environment implements EnvironmentInterface
{
    use AppEnvTrait;
    use ReadTrait;
    use WriteTrait;

    private bool $isMutable = false;

    /**
     * Loaded env content
     * @var array<string, mixed>
     */
    private array $envContent = [];

    private bool $loaded = false;

    private ?string $appEnv = null;

    public function setMutable(bool $isMutable): Environment
    {
        $this->isMutable = $isMutable;
        return $this;
    }

    /**
     * Sets the environment to load
     * @throws EnvException
     */
    public function setAppEnv(string $appEnv): Environment
    {
        if ($this->loaded) {
            throw EnvException::environmentAlreadyLoaded();
        }

        $this->appEnv = $appEnv;
        return $this;
    }

    /**
     * Loads environment variables from file
     * @throws EnvException|InvalidFileException|DiException|BaseException
     */
    public function load(): void
    {
        if ($this->loaded) {
            return;
        }

        [$appEnv, $envFile] = $this->resolveEnvironmentFile();
        $envContent = $this->loadDotenvFile($envFile);

        $this->appEnv = $appEnv;
        $this->envContent = $envContent;
        $this->loaded = true;
    }

    /**
     * @return array{string, string}
     * @throws EnvException|BaseException
     */
    private function resolveEnvironmentFile(): array
    {
        $baseDir = App::getBaseDir();

        $appEnv = $this->resolveAppEnv();

        $envFile = $this->getEnvFileName($appEnv);

        if (!file_exists($baseDir . DS . $envFile)) {
            throw EnvException::fileNotFound($envFile);
        }

        return [$appEnv, $envFile];
    }

    /**
     * Gets the environment name that load() uses: the one set with setAppEnv(),
     * APP_ENV, app_env in shared/config/env.php, or production
     */
    public function resolveAppEnv(): string
    {
        if ($this->appEnv !== null) {
            return $this->appEnv;
        }

        $appEnv = getenv('APP_ENV');

        if ($appEnv !== false && $appEnv !== '') {
            return $appEnv;
        }

        $appEnv = $_SERVER['APP_ENV'] ?? null;

        if (is_string($appEnv) && $appEnv !== '') {
            return $appEnv;
        }

        return $this->getAppEnvFromConfig();
    }

    private function getAppEnvFromConfig(): string
    {
        $filePath = App::getBaseDir() . DS . 'shared' . DS . 'config' . DS . 'env.php';

        if (!file_exists($filePath)) {
            return Env::PRODUCTION->value;
        }

        $envConfig = require $filePath;

        $appEnv = $envConfig['app_env'] ?? '';

        if (!is_string($appEnv) || $appEnv === '') {
            return Env::PRODUCTION->value;
        }

        return $appEnv;
    }

    private function isValidAppEnv(string $appEnv): bool
    {
        if ($appEnv === '' || str_contains($appEnv, '..')) {
            return false;
        }

        return !str_contains($appEnv, '/') && !str_contains($appEnv, '\\') && !str_contains($appEnv, "\0");
    }

    /**
     * @return array<string, mixed>
     * @throws InvalidFileException
     */
    private function loadDotenvFile(string $envFile): array
    {
        $loadedVars = Dotenv::createArrayBacked(App::getBaseDir(), $envFile)->load();

        return is_array($loadedVars) ? $loadedVars : [];
    }

    private function getEnvFilePath(): string
    {
        return App::getBaseDir() . DS . $this->getEnvFileName($this->getAppEnv());
    }

    /**
     * Gets the env file name of the given environment
     * @throws EnvException
     */
    public function getEnvFileName(string $appEnv): string
    {
        if (!$this->isValidAppEnv($appEnv)) {
            throw EnvException::invalidEnvironmentName($appEnv);
        }

        return '.env' . ($appEnv !== Env::PRODUCTION->value ? ".$appEnv" : '');
    }
}
