<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Adapters\Console\Stages\Boot;

use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Input\InputInterface;
use Quantum\Environment\Exceptions\EnvException;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Application;
use Dotenv\Exception\InvalidFileException;
use Quantum\App\Contracts\StageInterface;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Environment\Environment;
use Quantum\Console\CliCommand;
use Quantum\App\AppContext;
use Quantum\Di\Di;

/**
 * Class ResolveEnvironmentStage
 *
 * Lets a command that does not need the environment run when the .env file is missing or malformed:
 * the console boot stops before the environment is loaded and before the app commands are registered.
 * Every other command fails with the exception of the environment file.
 * It runs after the core commands are registered, so they are the ones it can find.
 * It adds the --env option, loads the environment it names, when given, and registers the loaded environment.
 *
 * @implements StageInterface<AppContext>
 * @package Quantum\App
 */
class ResolveEnvironmentStage implements StageInterface
{
    /**
     * @throws EnvException|InvalidFileException|DiException|BaseException
     */
    public function process(AppContext $context): void
    {
        $this->addEnvOption();

        $environment = new Environment();

        $appEnv = Di::get(InputInterface::class)->getParameterOption('--env', null, true);

        if (is_string($appEnv) && $appEnv !== '') {
            $environment->setAppEnv($appEnv);
        }

        try {
            $environment->load();
        } catch (EnvException|InvalidFileException $exception) {
            if ($this->requiresEnvironment()) {
                throw $exception;
            }

            $context->stop();
            return;
        }

        Di::set(Environment::class, $environment);
    }

    /**
     * Adds --env to every command, and binds the input so getFirstArgument() can tell
     * the value of --env from the command name, as Application::doRun() does
     * @throws DiException
     */
    private function addEnvOption(): void
    {
        $application = Di::get(Application::class);

        $application->getDefinition()->addOption(
            new InputOption('env', null, InputOption::VALUE_REQUIRED, 'The environment to run in')
        );

        try {
            Di::get(InputInterface::class)->bind($application->getDefinition());
        } catch (ExceptionInterface) {
            // The full binding and validation happen when the command runs
        }
    }

    /**
     * A CliCommand tells it itself, other commands (Symfony's list or help) do not need it,
     * and an unknown or missing command is treated as needing it
     * @throws DiException
     */
    private function requiresEnvironment(): bool
    {
        $application = Di::get(Application::class);
        $commandName = Di::get(InputInterface::class)->getFirstArgument();

        if ($commandName === null || !$application->has($commandName)) {
            return true;
        }

        $command = $application->get($commandName);

        return $command instanceof CliCommand && $command->requiresEnvironment();
    }
}
