<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Environment\Enums;

/**
 * Enum Env
 * @package Quantum\Environment
 */
enum Env: string
{
    /**
     * Production environment - live system used by end users.
     */
    case PRODUCTION = 'production';

    /**
     * Staging environment - pre-production environment for final testing.
     */
    case STAGING = 'staging';

    /**
     * Development environment - used by developers for active development.
     */
    case DEVELOPMENT = 'development';

    /**
     * Testing environment - used for automated tests and quality assurance.
     */
    case TESTING = 'testing';

    /**
     * Local environment - developer's local machine environment.
     */
    case LOCAL = 'local';
}
