<?php

namespace Quantum\Tests\Unit\Console\Commands;

use Quantum\Storage\Adapters\Local\LocalFileSystemAdapter;
use Quantum\Console\Commands\ResourceCacheClearCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Quantum\Storage\Factories\FileSystemFactory;
use Symfony\Component\Console\Command\Command;
use Quantum\Storage\Enums\FileSystemType;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Storage\FileSystem;
use Quantum\Config\Setup;
use ReflectionProperty;
use ReflectionMethod;
use Quantum\Di\Di;
use Mockery;

class ResourceCacheClearCommandTest extends AppTestCase
{
    private ResourceCacheClearCommand $command;

    private CommandTester $tester;

    public function setUp(): void
    {
        parent::setUp();

        $this->command = new ResourceCacheClearCommand();
        $this->tester = new CommandTester($this->command);
    }

    public function testCommandMetadata(): void
    {
        $this->assertSame('cache:clear', $this->command->getName());
        $this->assertSame('Clears resource cache', $this->command->getDescription());
        $this->assertSame('The command will clear the resource cache', $this->command->getHelp());
    }

    public function testCommandOptionsAreRegistered(): void
    {
        $definition = $this->command->getDefinition();

        $this->assertTrue($definition->hasOption('all'));
        $this->assertTrue($definition->hasOption('type'));
        $this->assertTrue($definition->hasOption('module'));
    }

    public function testExecShowsErrorWhenNoOptionsProvided(): void
    {
        config()->set('view_cache', ['cache_dir' => 'cache']);

        $cacheDir = base_dir() . DS . 'cache';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }

        $this->tester->execute([]);

        $output = $this->tester->getDisplay();
        $this->assertStringContainsString('Please specify at least one of the following options', $output);
        $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());

        @rmdir($cacheDir);
    }

    public function testInitTypeAcceptsKnownType(): void
    {
        $method = new ReflectionMethod($this->command, 'initType');
        $method->setAccessible(true);
        $method->invoke($this->command, 'views');

        $this->assertSame('views', $this->getPrivateProperty($this->command, 'type'));
    }

    public function testInitTypeThrowsForInvalidType(): void
    {
        $method = new ReflectionMethod($this->command, 'initType');
        $method->setAccessible(true);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cache type {invalid} is invalid.');
        $method->invoke($this->command, 'invalid');
    }

    public function testInitModuleAcceptsKnownModule(): void
    {
        config()->set('modules', ['Blog' => ['prefix' => 'blog'], 'Shop' => ['prefix' => 'shop']]);

        $method = new ReflectionMethod($this->command, 'initModule');
        $method->setAccessible(true);
        $method->invoke($this->command, 'BLOG');

        $this->assertSame('blog', $this->getPrivateProperty($this->command, 'module'));
    }

    public function testClearResourceModuleAndTypeRemovesMatchedFiles(): void
    {
        config()->set('view_cache', ['cache_dir' => 'cache']);

        $cacheDir = base_dir() . DS . 'var' . DS . 'tmp_cache_' . uniqid();
        $moduleDir = $cacheDir . DS . 'views' . DS . 'blog';
        mkdir($moduleDir, 0777, true);
        file_put_contents($moduleDir . DS . 'view.php', 'cached');

        $this->setPrivateProperty($this->command, 'cacheDir', $cacheDir);

        $method = new ReflectionMethod($this->command, 'clearResourceModuleAndType');
        $method->setAccessible(true);
        $method->invoke($this->command, $this->fs, 'blog', 'views');

        $this->assertFileDoesNotExist($moduleDir . DS . 'view.php');

        @rmdir($moduleDir);
        @rmdir($cacheDir . DS . 'views');
        @rmdir($cacheDir);
    }

    public function testExecClearsAllCacheWhenAllOptionProvided(): void
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_' . uniqid()]);

        $cacheDir = base_dir() . DS . config()->get('view_cache.cache_dir');
        mkdir($cacheDir, 0777, true);
        file_put_contents($cacheDir . DS . 'a.cache', 'value');

        $this->tester->execute(['--all' => true]);

        $this->assertFileDoesNotExist($cacheDir . DS . 'a.cache');
        $this->assertStringContainsString('Resource cache cleared successfully.', $this->tester->getDisplay());
        $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());

        @rmdir($cacheDir);
    }

    public function testExecSucceedsWhenThereIsNoCacheDirectory(): void
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_' . uniqid()]);

        $this->tester->execute(['--all' => true]);

        $this->assertStringContainsString('there is nothing to clear', $this->tester->getDisplay());
        $this->assertStringNotContainsString('Resource cache cleared successfully.', $this->tester->getDisplay());
        $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
    }

    public function testExecRequiresAnOptionWithoutACacheDirectory(): void
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_' . uniqid()]);

        $this->tester->execute([]);

        $this->assertStringContainsString('Please specify at least one of the following options', $this->tester->getDisplay());
        $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
    }

    public function testExecFailsWhenTheCachePathIsAFile(): void
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_' . uniqid()]);

        $cachePath = base_dir() . DS . config()->get('view_cache.cache_dir');
        file_put_contents($cachePath, 'value');

        try {
            $this->tester->execute(['--all' => true]);

            $this->assertStringContainsString('Cache directory does not exist or is not accessible.', $this->tester->getDisplay());
            $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
            $this->assertFileExists($cachePath);
        } finally {
            unlink($cachePath);
        }
    }

    public function testExecClearsTheLocalCacheWhenTheDefaultStorageIsACloudAdapter(): void
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_' . uniqid()]);

        $cacheDir = base_dir() . DS . config()->get('view_cache.cache_dir');
        mkdir($cacheDir, 0777, true);
        file_put_contents($cacheDir . DS . 'a.cache', 'value');

        $this->useCloudDefaultStorage();

        try {
            $this->tester->execute(['--all' => true]);

            $this->assertFileDoesNotExist($cacheDir . DS . 'a.cache');
            $this->assertStringContainsString('Resource cache cleared successfully.', $this->tester->getDisplay());
        } finally {
            @unlink($cacheDir . DS . 'a.cache');
            @rmdir($cacheDir);
        }
    }

    public function testExecFailsWhenTheCacheLinkHasNoTarget(): void
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_' . uniqid()]);

        $cachePath = base_dir() . DS . config()->get('view_cache.cache_dir');

        if (!@symlink($cachePath . '_missing', $cachePath)) {
            $this->markTestSkipped('Symbolic links cannot be created here.');
        }

        try {
            $this->tester->execute(['--all' => true]);

            $this->assertStringContainsString('Cache directory does not exist or is not accessible.', $this->tester->getDisplay());
            $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
        } finally {
            unlink($cachePath);
        }
    }

    public function testExecFailsWhenTheParentOfTheCacheDirectoryIsMissing(): void
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_parent_' . uniqid() . DS . 'cache']);

        $this->tester->execute(['--all' => true]);

        $this->assertStringContainsString('Cache directory does not exist or is not accessible.', $this->tester->getDisplay());
        $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
    }

    public function testExecFailsWhenTheParentOfTheCacheDirectoryCannotBeEntered(): void
    {
        $parentName = 'tmp_parent_' . uniqid();

        config()->set('view_cache', ['cache_dir' => $parentName . DS . 'cache']);

        $parent = base_dir() . DS . $parentName;
        mkdir($parent . DS . 'cache', 0777, true);
        chmod($parent, 0000);
        clearstatcache();

        try {
            if (is_dir($parent . DS . '.')) {
                $this->markTestSkipped('A folder cannot be locked here.');
            }

            $this->tester->execute(['--all' => true]);

            $this->assertStringContainsString('Cache directory does not exist or is not accessible.', $this->tester->getDisplay());
            $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
        } finally {
            chmod($parent, 0777);
            rmdir($parent . DS . 'cache');
            rmdir($parent);
        }
    }

    public function testExecClearsHiddenEntriesBelowTheCacheRoot(): void
    {
        $cacheDir = $this->createCache(['composer/.htaccess', 'test/.hidden/nested.cache']);

        try {
            $this->tester->execute(['--all' => true]);

            $this->assertStringContainsString('Resource cache cleared successfully.', $this->tester->getDisplay());
            $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
            $this->assertDirectoryDoesNotExist($cacheDir . DS . 'composer');
            $this->assertDirectoryDoesNotExist($cacheDir . DS . 'test');
        } finally {
            $this->removeCache($cacheDir);
        }
    }

    public function testExecKeepsHiddenFilesOfTheCacheRoot(): void
    {
        $cacheDir = $this->createCache(['.gitkeep', 'a.cache']);

        try {
            $this->tester->execute(['--all' => true]);

            $this->assertFileExists($cacheDir . DS . '.gitkeep');
            $this->assertFileDoesNotExist($cacheDir . DS . 'a.cache');
        } finally {
            $this->removeCache($cacheDir);
        }
    }

    public function testExecClearsHiddenFilesOfAType(): void
    {
        $cacheDir = $this->createCache(['views/test/.hidden', 'views/.hidden']);

        try {
            $this->tester->execute(['--type' => 'views']);

            $this->assertFileDoesNotExist($cacheDir . DS . 'views' . DS . '.hidden');
            $this->assertDirectoryDoesNotExist($cacheDir . DS . 'views' . DS . 'test');
            $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
        } finally {
            $this->removeCache($cacheDir);
        }
    }

    public function testExecClearsHiddenFilesOfAModule(): void
    {
        $cacheDir = $this->createCache(['views/test/.hidden', 'views/test/a.cache']);

        $this->setPrivateProperty($this->command, 'modules', ['test']);

        try {
            $this->tester->execute(['--module' => 'Test']);

            $this->assertFileDoesNotExist($cacheDir . DS . 'views' . DS . 'test' . DS . '.hidden');
            $this->assertFileDoesNotExist($cacheDir . DS . 'views' . DS . 'test' . DS . 'a.cache');
            $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
        } finally {
            $this->removeCache($cacheDir);
        }
    }

    public function testExecRemovesFolderLinksWithoutTouchingTheirTargets(): void
    {
        $cacheDir = $this->createCache(['views/a.cache']);

        $target = $cacheDir . '_target';
        mkdir($target);
        file_put_contents($target . DS . 'data.txt', 'value');
        file_put_contents($target . DS . '.env', 'value');

        try {
            if (!@symlink($target, $cacheDir . DS . 'views' . DS . 'link') || !@symlink($target, $cacheDir . DS . 'views' . DS . '.link')) {
                $this->markTestSkipped('Symbolic links cannot be created here.');
            }

            $this->tester->execute(['--all' => true]);

            $this->assertFileExists($target . DS . 'data.txt');
            $this->assertFileExists($target . DS . '.env');
            $this->assertDirectoryDoesNotExist($cacheDir . DS . 'views');
            $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
        } finally {
            $this->removeCache($cacheDir);
            $this->removeCache($target);
        }
    }

    public function testExecRemovesWindowsJunctionsWithoutTouchingTheirTargets(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Junctions exist only on Windows.');
        }

        $cacheDir = $this->createCache(['views/a.cache']);

        $target = $cacheDir . '_target';
        mkdir($target);
        file_put_contents($target . DS . 'data.txt', 'value');
        file_put_contents($target . DS . '.env', 'value');

        $junctions = [$cacheDir . DS . 'views' . DS . 'junction', $cacheDir . DS . 'views' . DS . '.junction'];

        try {
            foreach ($junctions as $junction) {
                exec('cmd /c mklink /J ' . escapeshellarg($junction) . ' ' . escapeshellarg($target), $output, $code);
                $this->assertSame(0, $code);
            }

            $this->tester->execute(['--all' => true]);

            $this->assertFileExists($target . DS . 'data.txt');
            $this->assertFileExists($target . DS . '.env');
            $this->assertDirectoryDoesNotExist($cacheDir . DS . 'views');
            $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
        } finally {
            foreach ($junctions as $junction) {
                // removes the junction itself, if the command left it
                @rmdir($junction);
            }

            $this->removeCache($cacheDir);
            $this->removeCache($target);
        }
    }

    public function testExecReportsAFolderThatCannotBeListed(): void
    {
        $this->assertFailedListingIsReported('*', 1);
    }

    public function testExecReportsHiddenEntriesThatCannotBeListed(): void
    {
        $this->assertFailedListingIsReported('.*', 1);
    }

    public function testExecReportsAFailedEmptinessCheck(): void
    {
        $this->assertFailedListingIsReported('*', 2);
    }

    public function testExecReportsAFolderThatCannotBeRead(): void
    {
        $this->assertUnreadableFolderIsReported(['--type' => 'views'], 'views');
    }

    public function testExecKeepsTheHiddenFilesOfALinkedType(): void
    {
        $this->assertLinkedFolderKeepsItsHiddenFiles(['--type' => 'views'], 'views');
    }

    public function testExecKeepsTheHiddenFilesOfALinkedModule(): void
    {
        $this->assertLinkedFolderKeepsItsHiddenFiles(['--module' => 'Test'], 'views/test');
    }

    public function testExecKeepsTheHiddenFilesOfALinkedModuleOfAType(): void
    {
        $this->assertLinkedFolderKeepsItsHiddenFiles(['--type' => 'views', '--module' => 'Test'], 'views/test');
    }

    public function testExecReportsAModuleFolderThatCannotBeRead(): void
    {
        $this->assertUnreadableFolderIsReported(['--module' => 'Test'], 'views/test');
    }

    public function testExecAcceptsAModuleOfTheModulesConfig(): void
    {
        // the module list is read from shared/config/modules.php of the test application
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_missing_' . uniqid()]);

        foreach (['Test', 'TEST'] as $module) {
            $command = new ResourceCacheClearCommand();
            $tester = new CommandTester($command);

            $tester->execute(['--module' => $module]);

            $this->assertStringNotContainsString('Module {', $tester->getDisplay());
            $this->assertSame('test', $this->getPrivateProperty($command, 'module'));
        }
    }

    public function testExecRejectsAModuleThatIsNotConfigured(): void
    {
        $this->tester->execute(['--module' => 'Unknown']);

        $this->assertStringContainsString('Module {unknown} does not exist.', $this->tester->getDisplay());
        $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
    }

    public function testImportConfigFallsBackWithoutViewCacheFile(): void
    {
        $sharedFile = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'view_cache.php';
        $hiddenFile = $sharedFile . '.hidden';

        rename($sharedFile, $hiddenFile);

        try {
            config()->delete('view_cache');

            $method = new ReflectionMethod($this->command, 'importConfig');
            $method->invoke($this->command);

            $cacheDir = new ReflectionProperty($this->command, 'cacheDir');

            $this->assertSame(base_dir() . DS . 'cache', $cacheDir->getValue($this->command));
        } finally {
            rename($hiddenFile, $sharedFile);
        }
    }

    /**
     * Makes a cloud storage the default one, which knows nothing about local paths
     */
    private function useCloudDefaultStorage(): void
    {
        if (!config()->has('fs')) {
            config()->import(new Setup('config', 'fs'));
        }

        config()->set('fs.default', FileSystemType::DROPBOX->value);

        $cloudStorage = Mockery::mock(FileSystem::class);
        $cloudStorage->shouldReceive('isDirectory', 'exists')->andReturn(false);

        if (!Di::isRegistered(FileSystemFactory::class)) {
            Di::register(FileSystemFactory::class);
        }

        $factory = Di::get(FileSystemFactory::class);
        $instances = $this->getPrivateProperty($factory, 'instances');

        $this->setPrivateProperty($factory, 'instances', [FileSystemType::DROPBOX->value => $cloudStorage] + $instances);
    }

    /**
     * Fails the given listing of the views folder, which has to be reported and keep the folder
     */
    private function assertFailedListingIsReported(string $mask, int $failingCall): void
    {
        $cacheDir = $this->createCache(['views/a.cache']);
        $failing = $cacheDir . DS . 'views' . DS . $mask;
        $calls = 0;

        $adapter = Mockery::mock(LocalFileSystemAdapter::class)->makePartial();
        $adapter->shouldReceive('glob')->andReturnUsing(function (string $pattern) use ($failing, $failingCall, &$calls) {
            return $pattern === $failing && ++$calls === $failingCall ? false : glob($pattern);
        });
        $adapter->shouldReceive('removeDirectory')->never();

        $this->useLocalAdapter($adapter);

        try {
            $this->tester->execute(['--all' => true]);

            $this->assertStringContainsString('Unable to read the directory', $this->tester->getDisplay());
            $this->assertStringNotContainsString('Resource cache cleared successfully.', $this->tester->getDisplay());
            $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
            $this->assertDirectoryExists($cacheDir . DS . 'views');
        } finally {
            $this->removeCache($cacheDir);
        }
    }

    /**
     * Clears a cache folder that is a link, which has to keep the hidden files of its target
     * @param array<string, string> $input
     */
    private function assertLinkedFolderKeepsItsHiddenFiles(array $input, string $linked): void
    {
        $cacheDir = $this->createCache(['asserts/a.cache']);
        $link = $cacheDir . DS . str_replace('/', DS, $linked);
        $target = $cacheDir . '_target';

        mkdir($target . DS . 'sub', 0777, true);

        foreach (['.env', 'data.cache', 'sub' . DS . '.hidden', 'sub' . DS . 'a.cache'] as $file) {
            file_put_contents($target . DS . $file, 'value');
        }

        if (!is_dir(dirname($link))) {
            mkdir(dirname($link), 0777, true);
        }

        try {
            $this->linkFolder($target, $link);
            $this->setPrivateProperty($this->command, 'modules', ['test']);

            $this->tester->execute($input);

            $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
            $this->assertFileExists($target . DS . '.env');
            $this->assertFileDoesNotExist($target . DS . 'data.cache');
            $this->assertDirectoryDoesNotExist($target . DS . 'sub');
            $this->assertDirectoryExists($link);
        } finally {
            // removes the link itself: a junction with rmdir(), a symbolic link with unlink()
            PHP_OS_FAMILY === 'Windows' ? @rmdir($link) : @unlink($link);

            $this->removeCache($cacheDir);
            $this->removeCache($target);
        }
    }

    /**
     * Links a folder: a junction on Windows, which needs no special rights, a symbolic link elsewhere
     */
    private function linkFolder(string $target, string $link): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            exec('cmd /c mklink /J ' . escapeshellarg($link) . ' ' . escapeshellarg($target), $output, $code);
            $this->assertSame(0, $code);
        } elseif (!@symlink($target, $link)) {
            $this->markTestSkipped('Symbolic links cannot be created here.');
        }
    }

    /**
     * Clears a cache with an unreadable folder, which has to be reported and left as it is
     * @param array<string, string> $input
     */
    private function assertUnreadableFolderIsReported(array $input, string $folder): void
    {
        $cacheDir = $this->createCache([$folder . '/a.cache']);
        $unreadable = $cacheDir . DS . str_replace('/', DS, $folder);

        // glob() returns no entries, not false, for a folder it cannot read
        $adapter = Mockery::mock(LocalFileSystemAdapter::class)->makePartial();
        $adapter->shouldReceive('isReadable')->andReturnUsing(fn (string $path): bool => $path !== $unreadable);
        $adapter->shouldReceive('glob')->andReturnUsing(function (string $pattern) use ($unreadable) {
            return dirname($pattern) === $unreadable ? [] : glob($pattern);
        });
        $adapter->shouldReceive('removeDirectory')->never();

        $this->useLocalAdapter($adapter);
        $this->setPrivateProperty($this->command, 'modules', ['test']);

        try {
            $this->tester->execute($input);

            $this->assertStringContainsString('Unable to read the directory', $this->tester->getDisplay());
            $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
            $this->assertFileExists($unreadable . DS . 'a.cache');
        } finally {
            $this->removeCache($cacheDir);
        }
    }

    private function useLocalAdapter(LocalFileSystemAdapter $adapter): void
    {
        FileSystemFactory::get(FileSystemType::LOCAL);
        $this->setPrivateProperty(Di::get(FileSystemFactory::class), 'instances', [FileSystemType::LOCAL->value => new FileSystem($adapter)]);
    }

    /**
     * Makes a cache directory holding the given files
     * @param array<int, string> $files
     */
    private function createCache(array $files): string
    {
        config()->set('view_cache', ['cache_dir' => 'tmp_cache_' . uniqid()]);

        $cacheDir = base_dir() . DS . config()->get('view_cache.cache_dir');

        foreach ($files as $file) {
            $path = $cacheDir . DS . str_replace('/', DS, $file);

            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }

            file_put_contents($path, 'value');
        }

        return $cacheDir;
    }

    private function removeCache(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (array_diff(scandir($dir), ['.', '..']) as $item) {
            $path = $dir . DS . $item;

            is_dir($path) && !is_link($path) ? $this->removeCache($path) : unlink($path);
        }

        rmdir($dir);
    }
}
