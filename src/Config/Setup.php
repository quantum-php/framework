<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Config;

use Quantum\Di\Exceptions\DiException;
use ReflectionException;

/**
 * Class Setup
 * @package Quantum\Config
 */
class Setup
{
    protected ?string $module;

    protected ?string $pathPrefix;

    protected ?string $fileName;

    protected string $exceptionMessage;

    protected ?string $defaultFile;

    /**
     * @param string|null $defaultFile the package's default file, used when neither the module nor shared has one
     * @throws DiException|ReflectionException
     */
    public function __construct(?string $pathPrefix = null, ?string $fileName = null, ?string $module = null, ?string $exceptionMessage = null, ?string $defaultFile = null)
    {
        $this->pathPrefix = $pathPrefix;
        $this->fileName = $fileName;
        $this->module = $module ?: request()->getCurrentModule();
        $this->exceptionMessage = $exceptionMessage ?: 'File `' . $pathPrefix . DS . $fileName . '` not found!';
        $this->defaultFile = $defaultFile;
    }

    /**
     * Sets the path prefix
     */
    public function setPathPrefix(string $pathPrefix): Setup
    {
        $this->pathPrefix = $pathPrefix;
        return $this;
    }

    /**
     * Gets the path prefix
     */
    public function getPathPrefix(): ?string
    {
        return $this->pathPrefix;
    }

    /**
     * Set the filename
     */
    public function setFilename(string $fileName): Setup
    {
        $this->fileName = $fileName;
        return $this;
    }

    /**
     * Gets the filename
     */
    public function getFilename(): ?string
    {
        return $this->fileName;
    }

    /**
     * Sets the module
     */
    public function setModule(string $module): Setup
    {
        $this->module = $module;
        return $this;
    }

    /**
     * Gets the module
     */
    public function getModule(): ?string
    {
        return $this->module;
    }

    /**
     * Sets the exception message
     */
    public function setExceptionMessage(string $exceptionMessage): Setup
    {
        $this->exceptionMessage = $exceptionMessage;
        return $this;
    }

    /**
     * Gets the exception message
     */
    public function getExceptionMessage(): string
    {
        return $this->exceptionMessage;
    }

    /**
     * Sets the package's default file
     */
    public function setDefaultFile(string $defaultFile): Setup
    {
        $this->defaultFile = $defaultFile;
        return $this;
    }

    /**
     * Gets the package's default file
     */
    public function getDefaultFile(): ?string
    {
        return $this->defaultFile;
    }
}
