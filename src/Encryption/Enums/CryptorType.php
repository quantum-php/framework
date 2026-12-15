<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Encryption\Enums;

/**
 * Enum CryptorType
 * @package Quantum\Encryption
 */
enum CryptorType: string
{
    case SYMMETRIC = 'symmetric';

    case ASYMMETRIC = 'asymmetric';
}
