<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Console\Commands;

use Quantum\Storage\Factories\FileSystemFactory;
use Quantum\Environment\Exceptions\EnvException;
use Quantum\Config\Exceptions\ConfigException;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Environment\Environment;
use Quantum\Console\CliCommand;
use ReflectionException;
use Quantum\App\App;

/**
 * Class EnvCommand
 * @package Quantum\Console
 */
class EnvCommand extends CliCommand
{
    /**
     * Command name
     */
    protected ?string $name = 'core:env';

    /**
     * Command description
     */
    protected ?string $description = 'Generates new .env file';

    /**
     * Command help text
     */
    protected ?string $help = 'The command will generate new .env file from .env.example';

    /**
     * Command options
     */
    protected array $options = [
        ['yes', 'y', 'none', 'Acceptance of the confirmation'],
    ];

    /**
     * The command creates the environment file, so it must run when there is none
     */
    protected bool $requiresEnvironment = false;

    /**
     * Executes the command and creates new .env file
     * @throws EnvException
     * @throws BaseException
     * @throws ConfigException
     * @throws DiException
     * @throws ReflectionException
     */
    public function exec(): void
    {
        $fs = FileSystemFactory::get();

        $baseDir = App::getBaseDir();

        $envFile = $this->getEnvFile();

        if (!$fs->exists($baseDir . DS . '.env.example')) {
            $this->error('.env.example file not found');
            return;
        }

        if ($fs->exists($baseDir . DS . $envFile) && !$this->getOption('yes') && !$this->confirm('The operation will overwrite values of the existing ' . $envFile . ' and will create new one from .env.example. Continue?')) {
            $this->info('Operation was canceled!');
            return;
        }

        $fs->copy(
            $baseDir . DS . '.env.example',
            $baseDir . DS . $envFile
        );

        $this->info($envFile . ' is successfully generated');
    }

    /**
     * Gets the env file the app loads: of the --env option, APP_ENV, env.php or production
     * @throws EnvException
     */
    private function getEnvFile(): string
    {
        $environment = new Environment();

        if ($this->getDefinition()->hasOption('env')) {
            $appEnv = $this->getOption('env');

            if (is_string($appEnv) && $appEnv !== '') {
                $environment->setAppEnv($appEnv);
            }
        }

        return $environment->getEnvFileName($environment->resolveAppEnv());
    }
}
