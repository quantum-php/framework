<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Stages\Boot;

use Quantum\Environment\Exceptions\EnvException;
use Quantum\App\Contracts\StageInterface;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Environment\Environment;
use Quantum\App\AppContext;
use Quantum\Di\Di;

/**
 * Class LoadEnvironmentStage
 *
 * Loads the environment that is already registered instead of creating one:
 * the console boot registers the environment of the --env option in ResolveEnvironmentStage.
 *
 * @implements StageInterface<AppContext>
 * @package Quantum\App
 */
class LoadEnvironmentStage implements StageInterface
{
    /**
     * @throws EnvException|DiException|BaseException
     */
    public function process(AppContext $context): void
    {
        if (Di::has(Environment::class)) {
            Di::get(Environment::class)->load();
            return;
        }

        $environment = new Environment();

        $environment->load();

        Di::set(Environment::class, $environment);
    }
}
