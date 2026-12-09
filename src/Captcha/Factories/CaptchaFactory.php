<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Captcha\Factories;

use Quantum\Captcha\Exceptions\CaptchaException;
use Quantum\Captcha\Contracts\CaptchaInterface;
use Quantum\Captcha\Adapters\RecaptchaAdapter;
use Quantum\Config\Exceptions\ConfigException;
use Quantum\Captcha\Adapters\HcaptchaAdapter;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Captcha\Enums\CaptchaType;
use Quantum\HttpClient\HttpClient;
use Quantum\Captcha\Captcha;
use Quantum\Config\Setup;
use ReflectionException;
use Quantum\Di\Di;

/**
 * Class CaptchaFactory
 * @package Quantum\Captcha
 */
class CaptchaFactory
{
    public const ADAPTERS = [
        CaptchaType::HCAPTCHA->value => HcaptchaAdapter::class,
        CaptchaType::RECAPTCHA->value => RecaptchaAdapter::class,
    ];

    /**
     * @var array<string, Captcha>
     */
    private array $instances = [];

    /**
     * @throws BaseException
     * @throws ConfigException
     * @throws DiException
     * @throws ReflectionException
     */
    public static function get(CaptchaType|string|null $adapter = null): Captcha
    {
        if (!Di::isRegistered(self::class)) {
            Di::register(self::class);
        }

        return Di::get(self::class)->resolve($adapter);
    }

    /**
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    public function resolve(CaptchaType|string|null $adapter = null): Captcha
    {
        $adapter = $adapter instanceof CaptchaType ? $adapter->value : $adapter;

        if (!config()->has('captcha')) {
            config()->import(new Setup('config', 'captcha', defaultFile: dirname(__DIR__) . DS . 'config' . DS . 'captcha.php'));
        }

        $adapter ??= config()->get('captcha.default');

        $adapterClass = $this->getAdapterClass($adapter);

        return $this->instances[$adapter] ??= $this->createInstance($adapterClass, $adapter);
    }

    /**
     * @throws CaptchaException|BaseException
     */
    private function createInstance(string $adapterClass, string $adapter): Captcha
    {
        $adapterInstance = new $adapterClass(config()->section('captcha.' . $adapter), new HttpClient());

        if (!$adapterInstance instanceof CaptchaInterface) {
            throw CaptchaException::adapterNotSupported($adapter);
        }

        return new Captcha($adapterInstance);
    }

    /**
     * @throws BaseException
     */
    private function getAdapterClass(string $adapter): string
    {
        if (!array_key_exists($adapter, self::ADAPTERS)) {
            throw CaptchaException::adapterNotSupported($adapter);
        }

        return self::ADAPTERS[$adapter];
    }
}
