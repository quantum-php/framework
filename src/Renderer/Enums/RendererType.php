<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Renderer\Enums;

/**
 * Enum RendererType
 * @package Quantum\Renderer
 */
enum RendererType: string
{
    case HTML = 'html';

    case TWIG = 'twig';
}
