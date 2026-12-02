<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Environment\Enums;

use Quantum\App\Enums\ExceptionMessages as BaseExceptionMessages;

/**
 * Class ExceptionMessages
 * @package Quantum\Environment
 */
final class ExceptionMessages extends BaseExceptionMessages
{
    public const IMMUTABLE_ENVIRONMENT = 'The environment is immutable. Modifications are not allowed.';

    public const ENVIRONMENT_NOT_LOADED = 'Environment not loaded. Call `load()` method first.';

    public const ENVIRONMENT_ALREADY_LOADED = 'Environment already loaded. Call `setAppEnv()` before `load()`.';

    public const INVALID_ENVIRONMENT_NAME = 'The environment name `{%1}` is not valid.';

    public const INVALID_WHOLE_NUMBER = 'The environment variable `{%1}` has the value `{%2}`, which is not a whole number.';
}
