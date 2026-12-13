<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Lang\Enums;

/**
 * Enum LangType
 * @package Quantum\Lang
 */
enum LangType: string
{
    case FILE = 'file';

    case DEEPL = 'deepl';

    case GOOGLE_TRANSLATE = 'google_translate';
}
