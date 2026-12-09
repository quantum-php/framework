<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Paginator\Enums;

/**
 * Enum PaginatorType
 * @package Quantum\Paginator
 */
enum PaginatorType: string
{
    case ARRAY = 'array';

    case MODEL = 'model';
}
