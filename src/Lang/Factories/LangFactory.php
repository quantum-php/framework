<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Lang\Factories;

use Quantum\Lang\Adapters\GoogleTranslateAdapter;
use Quantum\Lang\Contracts\LangAdapterInterface;
use Quantum\Config\Exceptions\ConfigException;
use Quantum\Lang\Exceptions\LangException;
use Quantum\App\Exceptions\BaseException;
use Quantum\Lang\Adapters\DeepLAdapter;
use Quantum\Lang\Adapters\FileAdapter;
use Quantum\Di\Exceptions\DiException;
use Quantum\HttpClient\HttpClient;
use Quantum\Lang\Enums\LangType;
use Quantum\Config\Setup;
use ReflectionException;
use Quantum\Lang\Lang;
use Quantum\Di\Di;

/**
 * Class LangFactory
 * @package Quantum\Lang
 */
class LangFactory
{
    public const ADAPTERS = [
        LangType::FILE->value => FileAdapter::class,
        LangType::DEEPL->value => DeepLAdapter::class,
        LangType::GOOGLE_TRANSLATE->value => GoogleTranslateAdapter::class,
    ];

    /**
     * @var array<string, Lang>
     */
    private array $instances = [];

    /**
     * @throws LangException|ConfigException|DiException|ReflectionException
     */
    public static function get(LangType|string|null $adapter = null): Lang
    {
        if (!Di::isRegistered(self::class)) {
            Di::register(self::class);
        }

        return Di::get(self::class)->resolve($adapter);
    }

    /**
     * Loads the lang config, unless it is loaded already
     * @internal The routes are built before the language is detected and need `lang.supported`.
     * @throws ConfigException|DiException|ReflectionException
     */
    public static function loadConfig(): void
    {
        if (!config()->has('lang')) {
            config()->import(new Setup('config', 'lang', defaultFile: dirname(__DIR__) . DS . 'config' . DS . 'lang.php'));
        }
    }

    /**
     * The language is detected only when the adapter is first created and stays fixed
     * for the cached instance; it changes with `Lang::setLang()`.
     * @throws LangException|ConfigException|DiException|ReflectionException|BaseException
     */
    public function resolve(LangType|string|null $adapter = null): Lang
    {
        $adapter = $adapter instanceof LangType ? $adapter->value : $adapter;

        self::loadConfig();

        $supported = (array) config()->get('lang.supported');
        $default = config()->get('lang.default_locale');
        $adapter ??= config()->get('lang.default');

        if (!$adapter) {
            throw LangException::misconfiguredDefaultAdapterConfig();
        }

        if (!isset($this->instances[$adapter])) {
            $lang = $this->detectLanguage($supported, $default);
            $adapterClass = $this->getAdapterClass($adapter);
            $this->instances[$adapter] = $this->createInstance($adapterClass, $adapter, $lang);
        }

        return $this->instances[$adapter];
    }

    /**
     * @throws BaseException
     */
    private function getAdapterClass(string $adapter): string
    {
        if (!array_key_exists($adapter, self::ADAPTERS)) {
            throw LangException::adapterNotSupported($adapter);
        }

        return self::ADAPTERS[$adapter];
    }

    /**
     * @throws BaseException|ReflectionException
     */
    private function createInstance(string $adapterClass, string $adapter, string $lang): Lang
    {
        $langConfig = config()->section('lang.' . $adapter);

        $langAdapter = $adapter === LangType::FILE->value
            ? new $adapterClass($lang, $langConfig)
            : new $adapterClass($lang, $langConfig, new HttpClient());

        if (!$langAdapter instanceof LangAdapterInterface) {
            throw LangException::adapterNotSupported($adapter);
        }

        return new Lang($lang, $langAdapter);
    }

    /**
     * @param array<string> $supported
     * @throws LangException|DiException|ReflectionException
     */
    private function detectLanguage(array $supported, ?string $default): string
    {
        $lang = $this->getLangFromQuery($supported);

        if (in_array($lang, [null, '', '0'], true)) {
            $lang = $this->getLangFromUrlSegment($supported);
        }

        if (in_array($lang, [null, '', '0'], true)) {
            $lang = $this->getLangFromHeader($supported);
        }

        if (in_array($lang, [null, '', '0'], true)) {
            $lang = $default;
        }

        if (!$lang) {
            throw LangException::misconfiguredDefaultConfig();
        }

        return $lang;
    }

    /**
     * @param array<string> $supported
     */
    private function getLangFromQuery(array $supported): ?string
    {
        $queryLang = request()->getQueryParam('lang');

        return $queryLang && in_array($queryLang, $supported) ? $queryLang : null;
    }

    /**
     * @param array<string> $supported
     * @throws DiException|ReflectionException
     */
    private function getLangFromUrlSegment(array $supported): ?string
    {
        $segmentIndex = config()->getInt('lang.url_segment', 0);

        if (!in_array(request()->getRoutePrefix(), [null, '', '0'], true) && $segmentIndex === 1) {
            $segmentIndex++;
        }

        $segmentLang = request()->getSegment($segmentIndex);

        return $segmentLang && in_array($segmentLang, $supported) ? $segmentLang : null;
    }

    /**
     * @param array<string> $supported
     * @throws DiException|ReflectionException
     */
    private function getLangFromHeader(array $supported): ?string
    {
        $acceptedLang = server()->acceptedLang();

        return $acceptedLang && in_array($acceptedLang, $supported) ? $acceptedLang : null;
    }
}
