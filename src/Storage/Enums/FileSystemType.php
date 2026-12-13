<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Storage\Enums;

/**
 * Enum FileSystemType
 * @package Quantum\Storage
 */
enum FileSystemType: string
{
    case LOCAL = 'local';

    case DROPBOX = 'dropbox';

    case GDRIVE = 'gdrive';
}
