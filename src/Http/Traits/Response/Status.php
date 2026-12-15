<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Http\Traits\Response;

use Quantum\Http\Enums\StatusCode;
use InvalidArgumentException;

/**
 * Trait Status
 * @package Quantum\Http
 */
trait Status
{
    /**
     * Status code
     */
    private int $__statusCode = StatusCode::OK->value;

    /**
     * Status texts
     * @var string[]
     */
    private array $texts = [
        StatusCode::CONTINUE->value => 'Continue',
        StatusCode::SWITCHING_PROTOCOLS->value => 'Switching Protocols',
        StatusCode::PROCESSING->value => 'Processing',
        StatusCode::EARLY_HINTS->value => 'Early Hints',

        StatusCode::OK->value => 'OK',
        StatusCode::CREATED->value => 'Created',
        StatusCode::ACCEPTED->value => 'Accepted',
        StatusCode::NON_AUTHORITATIVE_INFORMATION->value => 'Non-Authoritative Information',
        StatusCode::NO_CONTENT->value => 'No Content',
        StatusCode::RESET_CONTENT->value => 'Reset Content',
        StatusCode::PARTIAL_CONTENT->value => 'Partial Content',
        StatusCode::MULTI_STATUS->value => 'Multi-Status',
        StatusCode::ALREADY_REPORTED->value => 'Already Reported',
        StatusCode::IM_USED->value => 'IM Used',

        StatusCode::MULTIPLE_CHOICES->value => 'Multiple Choices',
        StatusCode::MOVED_PERMANENTLY->value => 'Moved Permanently',
        StatusCode::FOUND->value => 'Found',
        StatusCode::SEE_OTHER->value => 'See Other',
        StatusCode::NOT_MODIFIED->value => 'Not Modified',
        StatusCode::USE_PROXY->value => 'Use Proxy',
        StatusCode::SWITCH_PROXY->value => 'Switch Proxy',
        StatusCode::TEMPORARY_REDIRECT->value => 'Temporary Redirect',
        StatusCode::PERMANENT_REDIRECT->value => 'Permanent Redirect',

        StatusCode::BAD_REQUEST->value => 'Bad Request',
        StatusCode::UNAUTHORIZED->value => 'Unauthorized',
        StatusCode::PAYMENT_REQUIRED->value => 'Payment Required',
        StatusCode::FORBIDDEN->value => 'Forbidden',
        StatusCode::NOT_FOUND->value => 'Not Found',
        StatusCode::METHOD_NOT_ALLOWED->value => 'Method Not Allowed',
        StatusCode::NOT_ACCEPTABLE->value => 'Not Acceptable',
        StatusCode::PROXY_AUTHENTICATION_REQUIRED->value => 'Proxy Authentication Required',
        StatusCode::REQUEST_TIMEOUT->value => 'Request Timeout',
        StatusCode::CONFLICT->value => 'Conflict',
        StatusCode::GONE->value => 'Gone',
        StatusCode::LENGTH_REQUIRED->value => 'Length Required',
        StatusCode::PRECONDITION_FAILED->value => 'Precondition Failed',
        StatusCode::PAYLOAD_TOO_LARGE->value => 'Payload Too Large',
        StatusCode::URI_TOO_LONG->value => 'URI Too Long',
        StatusCode::UNSUPPORTED_MEDIA_TYPE->value => 'Unsupported Media Type',
        StatusCode::RANGE_NOT_SATISFIABLE->value => 'Range Not Satisfiable',
        StatusCode::EXPECTATION_FAILED->value => 'Expectation Failed',
        StatusCode::MISDIRECTED_REQUEST->value => 'Misdirected Request',
        StatusCode::UNPROCESSABLE_ENTITY->value => 'Unprocessable Entity',
        StatusCode::LOCKED->value => 'Locked',
        StatusCode::FAILED_DEPENDENCY->value => 'Failed Dependency',
        StatusCode::TOO_EARLY->value => 'Too Early',
        StatusCode::UPGRADE_REQUIRED->value => 'Upgrade Required',
        StatusCode::PRECONDITION_REQUIRED->value => 'Precondition Required',
        StatusCode::TOO_MANY_REQUESTS->value => 'Too Many Requests',
        StatusCode::REQUEST_HEADER_FIELDS_TOO_LARGE->value => 'Request Header Fields Too Large',
        StatusCode::UNAVAILABLE_FOR_LEGAL_REASONS->value => 'Unavailable For Legal Reasons',

        StatusCode::INTERNAL_SERVER_ERROR->value => 'Internal Server Error',
        StatusCode::NOT_IMPLEMENTED->value => 'Not Implemented',
        StatusCode::BAD_GATEWAY->value => 'Bad Gateway',
        StatusCode::SERVICE_UNAVAILABLE->value => 'Service Unavailable',
        StatusCode::GATEWAY_TIMEOUT->value => 'Gateway Timeout',
        StatusCode::HTTP_VERSION_NOT_SUPPORTED->value => 'HTTP Version Not Supported',
        StatusCode::VARIANT_ALSO_NEGOTIATES->value => 'Variant Also Negotiates',
        StatusCode::INSUFFICIENT_STORAGE->value => 'Insufficient Storage',
        StatusCode::LOOP_DETECTED->value => 'Loop Detected',
        StatusCode::NOT_EXTENDED->value => 'Not Extended',
        StatusCode::NETWORK_AUTHENTICATION_REQUIRED->value => 'Network Authentication Required',
    ];

    /**
     * Gets the reason phrase for a given HTTP status code.
     */
    public function getText(StatusCode|int $code): string
    {
        $code = $code instanceof StatusCode ? $code->value : $code;

        if (!isset($this->texts[$code])) {
            throw new InvalidArgumentException("Unknown HTTP status code: {$code}");
        }

        return $this->texts[$code];
    }

    /**
     * Sets the status code
     */
    public function setStatusCode(StatusCode|int $code): self
    {
        $code = $code instanceof StatusCode ? $code->value : $code;

        if (!isset($this->texts[$code])) {
            throw new InvalidArgumentException(sprintf('The HTTP status code "%s" is not valid.', $code));
        }

        $this->__statusCode = $code;

        return $this;
    }

    /**
     * Gets the status code
     */
    public function getStatusCode(): int
    {
        return $this->__statusCode;
    }

    /**
     * Gets the status text
     */
    public function getStatusText(): string
    {
        return $this->getText($this->__statusCode);
    }
}
