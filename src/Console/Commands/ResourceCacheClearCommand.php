<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Console\Commands;

use Quantum\Storage\Factories\FileSystemFactory;
use Quantum\Config\Exceptions\ConfigException;
use Quantum\Storage\Enums\FileSystemType;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Quantum\Storage\FileSystem;
use Quantum\Console\CliCommand;
use Quantum\Config\Setup;
use ReflectionException;
use Exception;

/**
 * Class ResourceCacheClearCommand
 * @package Quantum\Console
 */
class ResourceCacheClearCommand extends CliCommand
{
    /** The bits of a file mode that hold the type of the entry */
    private const FILE_TYPE_BITS = 0170000;

    /** The file type of a folder */
    private const DIRECTORY_TYPE = 0040000;

    /**
     * Command name
     */
    protected ?string $name = 'cache:clear';

    /**
     * Command description
     */
    protected ?string $description = 'Clears resource cache';

    /**
     * Command help text
     */
    protected ?string $help = 'The command will clear the resource cache';

    /**
     * Command options
     * @var array<int, array<int|string, mixed>>
     */
    protected array $options = [
        ['all', 'all', 'none', ''],
        ['type', 't', 'required', ''],
        ['module', 'm', 'required', ''],
    ];

    /**
     * @var array<int, string>
     */
    protected array $types = ['views', 'asserts'];

    /**
     * @var array<int, string>
     */
    protected array $modules = [];

    protected ?string $type = null;

    protected ?string $module = null;

    protected string $cacheDir = '';

    /**
     * @throws ConfigException|DiException|BaseException|ReflectionException
     */
    public function exec(): void
    {
        $fs = FileSystemFactory::get(FileSystemType::LOCAL);

        try {
            $this->importConfig();
            $this->initModule($this->getOption('module'));
            $this->initType($this->getOption('type'));
        } catch (Exception $e) {
            $this->error($e->getMessage());
            return;
        }

        if (!$this->module && !$this->type && empty($this->getOption('all'))) {
            $this->error('Please specify at least one of the following options: --all, --module=moduleName or --type=typeName!');
            return;
        }

        if (!$fs->isDirectory($this->cacheDir)) {
            if ($fs->exists($this->cacheDir) || is_link($this->cacheDir) || !$fs->isDirectory(dirname($this->cacheDir) . DS . '.')) {
                $this->error('Cache directory does not exist or is not accessible.');
                return;
            }

            $this->comment('The cache directory does not exist, there is nothing to clear.');
            return;
        }

        try {
            if ($this->module || $this->type) {
                $this->clearResourceModuleAndType($fs, $this->module, $this->type);
            } else {
                $this->removeFilesFromDirectory($fs, $this->cacheDir);
            }
        } catch (Exception $e) {
            $this->error($e->getMessage());
            return;
        }

        $this->info('Resource cache cleared successfully.');
    }

    private function importModules(): void
    {
        try {
            if (!config()->has('modules')) {
                config()->import(new Setup('config', 'modules'));
            }

            if (config()->has('modules') && is_array(config()->get('modules.modules'))) {
                $this->modules = array_keys(array_change_key_case(config()->get('modules.modules')));
            }
        } catch (ConfigException|DiException|ReflectionException $e) {
            $this->error($e->getMessage());
            return;
        }
    }

    /**
     * @throws ConfigException|DiException|ReflectionException
     */
    private function importConfig(): void
    {
        // The command has its own fallback below, so the config file is optional
        if (!config()->has('view_cache')) {
            config()->importIfExists(new Setup('config', 'view_cache'));
        }

        $this->cacheDir = base_dir() . DS . config()->get('view_cache.cache_dir', 'cache');
    }

    /**
     * @throws Exception
     */
    private function initModule(?string $moduleOption): void
    {
        if (!in_array($moduleOption, [null, '', '0'], true)) {
            $this->importModules();
            $module = strtolower($moduleOption);

            if (in_array($module, $this->modules)) {
                $this->module = $module;
            } else {
                throw new Exception('Module {' . $module . '} does not exist.');
            }
        }
    }

    /**
     * @throws Exception
     */
    private function initType(?string $typeOption): void
    {
        if (!in_array($typeOption, [null, '', '0'], true)) {
            $type = strtolower($typeOption);

            if (in_array($type, $this->types)) {
                $this->type = $type;
            } else {
                throw new Exception('Cache type {' . $type . '} is invalid.');
            }
        }
    }

    private function clearResourceModuleAndType(FileSystem $fs, ?string $moduleName = null, ?string $type = null): void
    {
        $dir = $this->cacheDir;

        if ($type) {
            $dir = $dir . DS . strtolower($type);
        }

        if (!$moduleName) {
            $this->removeFilesFromDirectory($fs, $dir);
            return;
        }

        if (!$type) {
            $dir = $dir . DS . '*';
        }

        foreach ($this->listEntries($fs, $dir . DS . strtolower($moduleName)) as $moduleDir) {
            $this->removeFilesFromDirectory($fs, $moduleDir);
        }
    }

    private function removeFilesFromDirectory(FileSystem $fs, string $dir): void
    {
        $entries = $this->listEntries($fs, $dir . DS . '*');

        // Hidden files and folders of the cache root, such as .gitkeep, or of a linked folder are not cache files
        if ($dir !== $this->cacheDir && !$this->isDirectoryLink($fs, $dir)) {
            $entries = array_merge($entries, $this->hiddenEntries($fs, $dir));
        }

        foreach ($entries as $entry) {
            if ($this->isDirectoryLink($fs, $entry)) {
                $this->removeDirectoryLink($fs, $entry);
            } elseif ($fs->isDirectory($entry)) {
                $this->removeFilesFromDirectory($fs, $entry);

                if ($fs->fileName($entry) !== config()->get('view_cache.cache_dir', 'cache') &&
                    count($this->listEntries($fs, $entry . DS . '*')) === 0
                ) {
                    $fs->removeDirectory($entry);
                }
            } else {
                $fs->remove($entry);
            }
        }
    }

    /**
     * Tells whether the path is a link to a folder, a Windows junction included
     */
    private function isDirectoryLink(FileSystem $fs, string $path): bool
    {
        return $fs->isDirectory($path) && (is_link($path) || $this->isJunction($path));
    }

    /**
     * Tells whether a folder is a Windows junction, which is_link() does not report
     */
    private function isJunction(string $directory): bool
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return false;
        }

        // A junction is a folder to is_dir(), but not to lstat()
        $stat = lstat($directory);

        // lstat() of a junction leaves a following is_dir() wrong, so forget what it cached
        clearstatcache(true, $directory);

        return $stat !== false && ($stat['mode'] & self::FILE_TYPE_BITS) !== self::DIRECTORY_TYPE;
    }

    /**
     * Removes a link to a folder, leaving its target untouched
     */
    private function removeDirectoryLink(FileSystem $fs, string $link): void
    {
        // Windows removes a folder link with rmdir(), other systems with unlink()
        PHP_OS_FAMILY === 'Windows' ? $fs->removeDirectory($link) : $fs->remove($link);
    }

    /**
     * @return array<int, string>
     * @throws Exception
     */
    private function hiddenEntries(FileSystem $fs, string $dir): array
    {
        return array_values(array_filter(
            $this->listEntries($fs, $dir . DS . '.*'),
            static fn (string $entry): bool => !in_array($fs->fileNameWithExtension($entry), ['.', '..'], true)
        ));
    }

    /**
     * @return array<int, string>
     * @throws Exception
     */
    private function listEntries(FileSystem $fs, string $pattern): array
    {
        $entries = $fs->glob($pattern);
        $directory = dirname($pattern);

        // glob() usually returns no entries, not false, for a folder it cannot read
        if ($entries === false || ($fs->isDirectory($directory) && !$fs->isReadable($directory))) {
            throw new Exception('Unable to read the directory: ' . $directory);
        }

        return $entries;
    }
}
