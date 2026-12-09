<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Archive\Enums;

/**
 * Enum ArchiveType
 * @package Quantum\Archive
 */
enum ArchiveType: string
{
    case PHAR = 'phar';

    case ZIP = 'zip';
}
