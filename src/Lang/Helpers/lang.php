<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

use Quantum\Config\Exceptions\ConfigException;
use Quantum\Lang\Exceptions\LangException;
use Quantum\Lang\Factories\LangFactory;
use Quantum\Di\Exceptions\DiException;

/**
 * Gets the current lang
 * @throws LangException|ConfigException|DiException|ReflectionException
 */
function current_lang(): ?string
{
    return LangFactory::get()->getLang();
}

/**
 * Gets translation
 * @param array<int|string, mixed>|string|null $params
 * @throws LangException|ConfigException|DiException|ReflectionException
 */
function t(string $key, array|string|null $params = null): ?string
{
    return LangFactory::get()->getTranslation($key, $params);
}

/**
 * Outputs the translation
 * @param array<int|string, mixed>|string|null $params
 * @throws LangException|ConfigException|DiException|ReflectionException
 */
function _t(string $key, array|string|null $params = null): void
{
    echo t($key, $params);
}
