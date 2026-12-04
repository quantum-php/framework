<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Console\Commands;

use Quantum\Config\Exceptions\ConfigException;
use Quantum\App\Exceptions\BaseException;
use Quantum\Storage\Enums\FileSystemType;
use Quantum\Di\Exceptions\DiException;
use Quantum\Storage\FileSystem;
use Quantum\Console\CliCommand;
use ReflectionException;

/**
 * Class ConfigPublishCommand
 * @package Quantum\Console
 */
class ConfigPublishCommand extends CliCommand
{
    /**
     * Command name
     */
    protected ?string $name = 'config:publish';

    /**
     * Command description
     */
    protected ?string $description = 'Publishes the default config of a package into the application';

    /**
     * Command help text
     */
    protected ?string $help = 'The command will copy the files of a package config folder into shared/config, or into a module config folder with --module';

    /**
     * Command arguments
     */
    protected array $args = [
        ['package', 'required', 'The package name, e.g. Cache'],
    ];

    /**
     * Command options
     */
    protected array $options = [
        ['module', 'm', 'required', 'The module to publish into, instead of shared/config'],
        ['yes', 'y', 'none', 'Overwrite an existing file'],
    ];

    /**
     * Executes the command and copies the package config files
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    public function exec(): void
    {
        $package = $this->packageName((string) $this->getArgument('package'));
        $module = (string) $this->getOption('module');

        if (!$this->packageHasConfig($package)) {
            $this->error('The package `' . $package . '` has no default config');
            return;
        }

        if ($module !== '' && !$this->moduleExists($module)) {
            $this->error('The module `' . $module . '` not found');
            return;
        }

        $targetDir = $this->targetDir($module);

        $existingFile = $this->firstExistingFile($package, $targetDir);

        if ($existingFile !== null && !$this->getOption('yes')) {
            $this->error('The file `' . $existingFile . '` already exists, use -y to overwrite');
            return;
        }

        if (!$this->copyConfigFiles($package, $targetDir)) {
            $this->error('Could not publish the default config of `' . $package . '` to `' . $targetDir . '`');
            return;
        }

        $this->info('The default config of `' . $package . '` published to `' . $targetDir . '`');
    }

    /**
     * Gets the real package name, matching it regardless of case
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    private function packageName(string $package): string
    {
        foreach ($this->fs()->listDirectory(dirname(__DIR__, 2)) ?: [] as $packageDir) {
            if (strcasecmp($this->fs()->fileName($packageDir), $package) === 0) {
                return $this->fs()->fileName($packageDir);
            }
        }

        return $package;
    }

    /**
     * Checks that the package exists and has a config folder
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    private function packageHasConfig(string $package): bool
    {
        return $this->fs()->isDirectory($this->packageConfigDir($package));
    }

    /**
     * Checks that the module exists
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    private function moduleExists(string $module): bool
    {
        return $this->fs()->isDirectory(modules_dir() . DS . $module);
    }

    /**
     * Gets the folder to publish into: the module config folder or shared/config
     */
    private function targetDir(string $module): string
    {
        if ($module !== '') {
            return modules_dir() . DS . $module . DS . 'config';
        }

        return base_dir() . DS . 'shared' . DS . 'config';
    }

    /**
     * Gets the first package config file that already exists in the target folder
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    private function firstExistingFile(string $package, string $targetDir): ?string
    {
        foreach ($this->packageConfigFiles($package) as $file) {
            $targetFile = $targetDir . DS . $this->fs()->fileNameWithExtension($file);

            if ($this->fs()->exists($targetFile)) {
                return $targetFile;
            }
        }

        return null;
    }

    /**
     * Copies the package config files into the target folder, creating the folder when missing
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    private function copyConfigFiles(string $package, string $targetDir): bool
    {
        if (!$this->makeDirectories($targetDir)) {
            return false;
        }

        foreach ($this->packageConfigFiles($package) as $file) {
            if (!$this->fs()->copy($file, $targetDir . DS . $this->fs()->fileNameWithExtension($file))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Creates the folder and its missing parent folders
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    private function makeDirectories(string $dir): bool
    {
        if ($this->fs()->isDirectory($dir)) {
            return true;
        }

        if (dirname($dir) === $dir) {
            return false;
        }

        return $this->makeDirectories(dirname($dir)) && $this->fs()->makeDirectory($dir);
    }

    /**
     * Gets the config files of the package
     * @return array<string>
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    private function packageConfigFiles(string $package): array
    {
        return $this->fs()->glob($this->packageConfigDir($package) . DS . '*.php') ?: [];
    }

    /**
     * Gets the config folder of the package: src/<Package>/config
     */
    private function packageConfigDir(string $package): string
    {
        return dirname(__DIR__, 2) . DS . $package . DS . 'config';
    }

    /**
     * Gets the local file system
     * @throws ConfigException|BaseException|DiException|ReflectionException
     */
    protected function fs(): FileSystem
    {
        return fs(FileSystemType::LOCAL);
    }
}
