<?php

namespace Quantum\Tests\Unit\Console\Commands;

use Symfony\Component\Console\Tester\CommandTester;
use Quantum\Console\Commands\ConfigPublishCommand;
use Quantum\Tests\Unit\AppTestCase;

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
    }

    public function testFailsForAnUnknownPackage(): void
    {
        $this->tester->execute(['package' => 'Unknown']);

        $this->assertStringContainsString('The package `Unknown` has no default config', $this->tester->getDisplay());
    }

    public function testFailsForAPackageWithoutConfig(): void
    {
        $this->tester->execute(['package' => 'Console']);

        $this->assertStringContainsString('The package `Console` has no default config', $this->tester->getDisplay());
    }
}
