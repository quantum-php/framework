<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Factories;

use Quantum\App\Adapters\Console\ConsoleAppAdapter;
use Quantum\App\Adapters\Web\WebAppAdapter;
use Quantum\App\Exceptions\BaseException;
use Quantum\App\Enums\AppType;
use Quantum\App\AppContext;
use Quantum\Di\DiContainer;
use Quantum\App\App;

/**
 * Class AppFactory
 * @package Quantum\App
 */
class AppFactory
{
    /**
     * Supported adapters
     */
    public const ADAPTERS = [
        AppType::WEB->value => WebAppAdapter::class,
        AppType::CONSOLE->value => ConsoleAppAdapter::class,
    ];

    /**
     * @var array<string, App>
     */
    private static array $instances = [];

    /**
     * @throws BaseException
     */
    public static function create(AppType $type, string $baseDir): App
    {

        return self::$instances[$type->value] ??= self::createInstance($type, $baseDir);
    }

    public static function destroy(AppType $type): void
    {
        unset(self::$instances[$type->value]);
    }

    /**
     * @throws BaseException
     */
    private static function createInstance(AppType $type, string $baseDir): App
    {
        $container = new DiContainer();

        $context = new AppContext($baseDir, $container, $type);
        App::setContext($context);

        $adapterClass = self::ADAPTERS[$type->value];

        $adapter = new $adapterClass($context);
        $adapter->boot();

        return new App($adapter);
    }
}
