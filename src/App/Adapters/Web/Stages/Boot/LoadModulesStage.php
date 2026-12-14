<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Adapters\Web\Stages\Boot;

use Quantum\Config\Exceptions\ConfigException;
use Quantum\Module\Exceptions\ModuleException;
use Quantum\Router\Exceptions\RouteException;
use Quantum\App\Contracts\StageInterface;
use Quantum\Lang\Factories\LangFactory;
use Quantum\Di\Exceptions\DiException;
use Quantum\Router\RouteCollection;
use Quantum\Router\RouteBuilder;
use Quantum\Module\ModuleLoader;
use Quantum\Router\RouteToken;
use Quantum\App\AppContext;
use ReflectionException;
use Quantum\Di\Di;

/**
 * Class LoadModulesStage
 * @implements StageInterface<AppContext>
 * @package Quantum\App
 */
class LoadModulesStage implements StageInterface
{
    /**
     * @throws ModuleException|RouteException|ConfigException|DiException|ReflectionException
     */
    public function process(AppContext $context): void
    {
        if (!Di::isRegistered(ModuleLoader::class)) {
            Di::register(ModuleLoader::class);
        }

        $moduleLoader = Di::get(ModuleLoader::class);

        LangFactory::loadConfig();

        $langToken = new RouteToken('@lang', (array) config()->get('lang.supported'));

        $collection = (new RouteBuilder($langToken))->build(
            $moduleLoader->loadModulesRoutes(),
            $moduleLoader->getModuleConfigs()
        );

        if (!Di::has(RouteCollection::class)) {
            Di::set(RouteCollection::class, $collection);
        }
    }
}
