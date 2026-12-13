<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Logger\Factories;

use Quantum\Logger\Contracts\ReportableInterface;
use Quantum\Logger\Exceptions\LoggerException;
use Quantum\Config\Exceptions\ConfigException;
use Quantum\Logger\Adapters\MessageAdapter;
use Quantum\Logger\Adapters\SingleAdapter;
use Quantum\Logger\Adapters\DailyAdapter;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Logger\Enums\LoggerType;
use Quantum\Logger\LoggerConfig;
use Quantum\Logger\Logger;
use Quantum\Config\Setup;
use ReflectionException;
use Quantum\Di\Di;

/**
 * Class LoggerFactory
 * @package Quantum\Logger
 */
class LoggerFactory
{
    public const ADAPTERS = [
        LoggerType::SINGLE->value => SingleAdapter::class,
        LoggerType::DAILY->value => DailyAdapter::class,
        LoggerType::MESSAGE->value => MessageAdapter::class,
    ];

    /**
     * @var array<string, Logger>
     */
    private array $instances = [];

    /**
     * @throws ConfigException|DiException|BaseException|ReflectionException
     */
    public static function get(LoggerType|string|null $adapter = null): Logger
    {
        if (!Di::isRegistered(self::class)) {
            Di::register(self::class);
        }

        return Di::get(self::class)->resolve($adapter);
    }

    /**
     * @throws ConfigException|DiException|BaseException|ReflectionException
     */
    public function resolve(LoggerType|string|null $adapter = null): Logger
    {
        $adapter = $adapter instanceof LoggerType ? $adapter->value : $adapter;

        if (!config()->has('logging')) {
            config()->import(new Setup('config', 'logging', defaultFile: dirname(__DIR__) . DS . 'config' . DS . 'logging.php'));
        }

        $isDebug = is_debug_mode();

        if (!$isDebug && $adapter === LoggerType::MESSAGE->value) {
            throw LoggerException::adapterNotSupported(LoggerType::MESSAGE->value);
        }

        $adapter = $isDebug && is_web_app() ? LoggerType::MESSAGE->value : ($adapter ?? config()->get('logging.default'));

        $adapterClass = $this->getAdapterClass($adapter);

        $logLevel = config()->get('logging.' . $adapter . '.level', 'error');

        LoggerConfig::setAppLogLevel($logLevel);

        return $this->instances[$adapter] ??= $this->createInstance($adapterClass, $adapter);
    }

    /**
     * @throws DiException|BaseException|ReflectionException
     */
    private function createInstance(string $adapterClass, string $adapter): Logger
    {
        if ($adapter === LoggerType::MESSAGE->value) {
            return new Logger(new MessageAdapter(config()->getInt('logging.message.limit', 1000)));
        }

        $adapterInstance = new $adapterClass(config()->section('logging.' . $adapter));

        if (!$adapterInstance instanceof ReportableInterface) {
            throw LoggerException::adapterNotSupported($adapter);
        }

        return new Logger($adapterInstance);
    }

    /**
     * @throws BaseException
     */
    private function getAdapterClass(string $adapter): string
    {
        if (!array_key_exists($adapter, self::ADAPTERS)) {
            throw LoggerException::adapterNotSupported($adapter);
        }

        return self::ADAPTERS[$adapter];
    }
}
