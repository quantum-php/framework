<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Stages\Boot;

use Quantum\Config\Exceptions\ConfigException;
use Quantum\Logger\Factories\LoggerFactory;
use Quantum\App\Contracts\StageInterface;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Tracer\ErrorHandler;
use Quantum\App\AppContext;
use ReflectionException;
use Quantum\App\App;
use Quantum\Di\Di;

/**
 * Class SetupErrorHandlerStage
 * @implements StageInterface<AppContext>
 * @package Quantum\App
 */
class SetupErrorHandlerStage implements StageInterface
{
    /**
     * @throws ConfigException|DiException|BaseException|ReflectionException
     */
    public function process(AppContext $context): void
    {
        if (!Di::isRegistered(ErrorHandler::class)) {
            Di::register(ErrorHandler::class);
        }

        Di::get(ErrorHandler::class)->setup(LoggerFactory::get());

        // Reported here, after the setup, so the error handler logs it: the environment loads before it
        if (is_debug_mode() && file_exists(App::getBaseDir() . DS . 'shared' . DS . 'config' . DS . 'env.php')) {
            trigger_error('shared/config/env.php is deprecated and will be removed in 3.3.0. Set the environment with APP_ENV, or with --env on php qt commands.', E_USER_DEPRECATED);
        }
    }
}
