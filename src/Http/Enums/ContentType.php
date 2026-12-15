<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Http\Enums;

/**
 * Enum ContentType
 * @package Quantum\Http
 */
enum ContentType: string
{
    /**
     * HTML content type
     */
    case HTML = 'text/html';

    /**
     * XML content type
     */
    case XML = 'application/xml';

    /**
     * JSON content type
     */
    case JSON = 'application/json';

    /**
     * JSONP content type
     */
    case JSONP = 'application/javascript';

    /**
     * Multipart form data
     */
    case FORM_DATA = 'multipart/form-data';

    /**
     * URL encoded
     */
    case URL_ENCODED = 'application/x-www-form-urlencoded';

    /**
     * Default content type for binary streams
     */
    case OCTET_STREAM = 'application/octet-stream';
}
