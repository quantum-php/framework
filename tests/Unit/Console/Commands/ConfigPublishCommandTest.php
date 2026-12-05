<?php

namespace Quantum\Tests\Unit\Console\Commands;

use Symfony\Component\Console\Tester\CommandTester;
use Quantum\Console\Commands\ConfigPublishCommand;
use Symfony\Component\Console\Command\Command;
use Quantum\Storage\Enums\FileSystemType;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Storage\FileSystem;
use ReflectionMethod;
use Mockery;

class ConfigPublishCommandTest extends AppTestCase
{
    private ConfigPublishCommand $command;

    private CommandTester $tester;

    private string $sharedFile;

    private string $sharedBackup;

    private string $moduleFile;

    private string $defaultFile;

    public function setUp(): void
    {
        parent::setUp();

        $this->command = new ConfigPublishCommand();
        $this->tester = new CommandTester($this->command);

        $this->sharedFile = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'view_cache.php';
        $this->sharedBackup = (string) file_get_contents($this->sharedFile);
        $this->moduleFile = PROJECT_ROOT . DS . 'modules' . DS . 'Test' . DS . 'config' . DS . 'view_cache.php';
        $this->defaultFile = dirname(__DIR__, 4) . DS . 'src' . DS . 'ResourceCache' . DS . 'config' . DS . 'view_cache.php';
    }

    public function tearDown(): void
    {
        file_put_contents($this->sharedFile, $this->sharedBackup);

        if (file_exists($this->moduleFile)) {
            unlink($this->moduleFile);
        }

        parent::tearDown();
    }

    public function testCommandMetadata(): void
    {
        $this->assertSame('config:publish', $this->command->getName());
        $this->assertTrue($this->command->getDefinition()->hasArgument('package'));
        $this->assertTrue($this->command->getDefinition()->hasOption('module'));
        $this->assertTrue($this->command->getDefinition()->hasOption('yes'));
    }

    public function testPublishesTheDefaultIntoSharedConfig(): void
    {
        unlink($this->sharedFile);

        $this->tester->execute(['package' => 'ResourceCache']);

        $this->assertFileEquals($this->defaultFile, $this->sharedFile);
        $this->assertStringContainsString('published', $this->tester->getDisplay());
        $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
    }

    public function testPublishesTheDefaultIntoAModule(): void
    {
        $this->tester->execute(['package' => 'ResourceCache', '--module' => 'Test']);

        $this->assertFileEquals($this->defaultFile, $this->moduleFile);
        $this->assertSame($this->sharedBackup, file_get_contents($this->sharedFile));
    }

    public function testFailsOnAnExistingFileWithoutYes(): void
    {
        file_put_contents($this->sharedFile, "<?php\n\nreturn ['edited' => true];\n");

        $this->tester->execute(['package' => 'ResourceCache']);

        $this->assertSame("<?php\n\nreturn ['edited' => true];\n", file_get_contents($this->sharedFile));
        $this->assertStringContainsString('already exists, use -y to overwrite', $this->tester->getDisplay());
        $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
    }

    public function testOverwritesAnExistingFileWithYes(): void
    {
        file_put_contents($this->sharedFile, "<?php\n\nreturn ['edited' => true];\n");

        $this->tester->execute(['package' => 'ResourceCache', '--yes' => true]);

        $this->assertFileEquals($this->defaultFile, $this->sharedFile);
    }

    public function testFailsForAnUnknownModule(): void
    {
        $this->tester->execute(['package' => 'ResourceCache', '--module' => 'Missing']);

        $this->assertStringContainsString('The module `Missing` not found', $this->tester->getDisplay());
        $this->assertDirectoryDoesNotExist(PROJECT_ROOT . DS . 'modules' . DS . 'Missing');
        $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
    }

    public function testFailsForAnUnknownPackage(): void
    {
        $this->tester->execute(['package' => 'Unknown']);

        $this->assertStringContainsString('The package `Unknown` has no default config', $this->tester->getDisplay());
        $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
    }

    public function testFailsForAPackageWithoutConfig(): void
    {
        $this->tester->execute(['package' => 'Console']);

        $this->assertStringContainsString('The package `Console` has no default config', $this->tester->getDisplay());
    }

    public function testPackageNameIgnoresCase(): void
    {
        unlink($this->sharedFile);

        $this->tester->execute(['package' => 'resourcecache']);

        $this->assertFileEquals($this->defaultFile, $this->sharedFile);
        $this->assertStringContainsString('The default config of `ResourceCache` published', $this->tester->getDisplay());
    }

    public function testCreatesMissingParentFolders(): void
    {
        $baseDir = base_dir() . DS . 'var' . DS . 'tmp_publish_' . uniqid();
        $targetDir = $baseDir . DS . 'shared' . DS . 'config';

        try {
            $method = new ReflectionMethod($this->command, 'copyConfigFiles');

            $this->assertTrue($method->invoke($this->command, 'ResourceCache', $targetDir));
            $this->assertFileEquals($this->defaultFile, $targetDir . DS . 'view_cache.php');
        } finally {
            @unlink($targetDir . DS . 'view_cache.php');
            @rmdir($targetDir);
            @rmdir($baseDir . DS . 'shared');
            @rmdir($baseDir);
        }
    }

    public function testReportsAnErrorWhenTheCopyFails(): void
    {
        unlink($this->sharedFile);

        $fs = Mockery::mock(fs(FileSystemType::LOCAL));
        $fs->shouldReceive('copy')->andReturn(false);

        $command = new class ($fs) extends ConfigPublishCommand {
            public function __construct(private readonly FileSystem $fileSystem)
            {
                parent::__construct();
            }

            protected function fs(): FileSystem
            {
                return $this->fileSystem;
            }
        };

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'ResourceCache']);

        $this->assertStringContainsString('Could not publish the default config of `ResourceCache`', $tester->getDisplay());
        $this->assertStringNotContainsString('published to', $tester->getDisplay());
        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
    }

    public function testMakeDirectoriesStopsAtAMissingRoot(): void
    {
        $fs = Mockery::mock(fs(FileSystemType::LOCAL));
        $fs->shouldReceive('isDirectory')->andReturn(false);
        $fs->shouldReceive('makeDirectory')->never();

        $command = new class ($fs) extends ConfigPublishCommand {
            public function __construct(private readonly FileSystem $fileSystem)
            {
                parent::__construct();
            }

            protected function fs(): FileSystem
            {
                return $this->fileSystem;
            }
        };

        $method = new ReflectionMethod(ConfigPublishCommand::class, 'makeDirectories');

        $this->assertFalse($method->invoke($command, DS . 'missing' . DS . 'config'));
    }
}
