<?php

namespace Quantum\Tests\Unit\Console\Commands;

use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Tester\CommandTester;
use Quantum\Environment\Exceptions\EnvException;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Helper\HelperSet;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Application;
use Quantum\Console\Commands\EnvCommand;
use Quantum\Tests\Unit\AppTestCase;

class EnvCommandTest extends AppTestCase
{
    private EnvCommand $command;

    private CommandTester $tester;

    private string|false $appEnv;

    public function setUp(): void
    {
        parent::setUp();

        $this->command = new EnvCommand();
        $this->tester = new CommandTester($this->command);

        // phpunit.xml sets APP_ENV=testing; production makes the command create .env
        $this->appEnv = getenv('APP_ENV');
        putenv('APP_ENV=production');
    }

    public function tearDown(): void
    {
        if ($this->appEnv === false) {
            putenv('APP_ENV');
        } else {
            putenv('APP_ENV=' . $this->appEnv);
        }

        parent::tearDown();
    }

    public function testCommandMetadata(): void
    {
        $this->assertSame('core:env', $this->command->getName());
        $this->assertSame('Generates new .env file', $this->command->getDescription());
        $this->assertSame('The command will generate new .env file from .env.example', $this->command->getHelp());
    }

    public function testCommandDoesNotRequireTheEnvironment(): void
    {
        $this->assertFalse($this->command->requiresEnvironment());
    }

    public function testExecAsksForConfirmationWhenTheBaseDirEnvFileExists(): void
    {
        $envFile = base_dir() . DS . '.env';
        $workingDirectory = getcwd();

        $this->assertFileDoesNotExist($envFile);

        try {
            $this->createFile($envFile, "ORIGINAL=1\n");

            // A different working directory shows that the command looks at the base dir and not at the current dir
            chdir(sys_get_temp_dir());

            $this->command->setHelperSet(new HelperSet(['question' => new QuestionHelper()]));
            $this->tester->setInputs(['no']);
            $this->tester->execute([]);

            $this->assertStringContainsString('Operation was canceled!', $this->tester->getDisplay());
            $this->assertSame("ORIGINAL=1\n", file_get_contents($envFile));
            $this->assertSame(Command::SUCCESS, $this->tester->getStatusCode());
        } finally {
            chdir($workingDirectory);
            $this->removeFile($envFile);
        }
    }

    public function testExecOverwritesTheBaseDirEnvFileWithoutAskingWhenYesIsGiven(): void
    {
        $envFile = base_dir() . DS . '.env';

        $this->assertFileDoesNotExist($envFile);

        try {
            $this->createFile($envFile, "ORIGINAL=1\n");

            $this->tester->execute(['--yes' => true]);

            $this->assertStringContainsString('.env is successfully generated', $this->tester->getDisplay());
            $this->assertSame(file_get_contents(base_dir() . DS . '.env.example'), file_get_contents($envFile));
        } finally {
            $this->removeFile($envFile);
        }
    }

    public function testExecCreatesTheEnvFileWithoutAskingWhenThereIsNone(): void
    {
        $envFile = base_dir() . DS . '.env';

        $this->assertFileDoesNotExist($envFile);

        try {
            $this->tester->execute([]);

            $this->assertStringContainsString('.env is successfully generated', $this->tester->getDisplay());
            $this->assertFileExists($envFile);
            $this->assertSame(file_get_contents(base_dir() . DS . '.env.example'), file_get_contents($envFile));
        } finally {
            $this->removeFile($envFile);
        }
    }

    public function testExecCreatesTheEnvFileOfTheEnvOption(): void
    {
        $envFile = base_dir() . DS . '.env.staging';

        $this->assertFileDoesNotExist($envFile);

        try {
            $this->addEnvOption();

            $this->tester->execute(['--env' => 'staging']);

            $this->assertStringContainsString('.env.staging is successfully generated', $this->tester->getDisplay());
            $this->assertSame(file_get_contents(base_dir() . DS . '.env.example'), file_get_contents($envFile));
            $this->assertFileDoesNotExist(base_dir() . DS . '.env');
        } finally {
            $this->removeFile($envFile);
            $this->removeFile(base_dir() . DS . '.env');
        }
    }

    public function testExecAsksBeforeOverwritingTheEnvFileOfTheEnvOption(): void
    {
        $envFile = base_dir() . DS . '.env.staging';

        $this->assertFileDoesNotExist($envFile);

        try {
            $this->createFile($envFile, "ORIGINAL=1\n");
            $this->addEnvOption();

            $this->command->setHelperSet(new HelperSet(['question' => new QuestionHelper()]));
            $this->tester->setInputs(['no']);
            $this->tester->execute(['--env' => 'staging']);

            $this->assertStringContainsString('existing .env.staging', $this->tester->getDisplay());
            $this->assertStringContainsString('Operation was canceled!', $this->tester->getDisplay());
            $this->assertSame("ORIGINAL=1\n", file_get_contents($envFile));
        } finally {
            $this->removeFile($envFile);
        }
    }

    public function testExecCreatesTheEnvFileForTheProductionEnvOption(): void
    {
        $envFile = base_dir() . DS . '.env';

        $this->assertFileDoesNotExist($envFile);

        try {
            $this->addEnvOption();

            $this->tester->execute(['--env' => 'production']);

            $this->assertStringContainsString('.env is successfully generated', $this->tester->getDisplay());
            $this->assertFileExists($envFile);
        } finally {
            $this->removeFile($envFile);
        }
    }

    public function testExecCreatesTheEnvFileOfAppEnv(): void
    {
        $envFile = base_dir() . DS . '.env.staging';

        $this->assertFileDoesNotExist($envFile);

        putenv('APP_ENV=staging');

        try {
            $this->tester->execute([]);

            $this->assertStringContainsString('.env.staging is successfully generated', $this->tester->getDisplay());
            $this->assertFileExists($envFile);
            $this->assertFileDoesNotExist(base_dir() . DS . '.env');
        } finally {
            $this->removeFile($envFile);
            $this->removeFile(base_dir() . DS . '.env');
        }
    }

    public function testExecPrefersTheEnvOptionOverAppEnv(): void
    {
        $envFile = base_dir() . DS . '.env.local';

        $this->assertFileDoesNotExist($envFile);

        putenv('APP_ENV=staging');

        try {
            $this->addEnvOption();

            $this->tester->execute(['--env' => 'local']);

            $this->assertStringContainsString('.env.local is successfully generated', $this->tester->getDisplay());
            $this->assertFileDoesNotExist(base_dir() . DS . '.env.staging');
        } finally {
            $this->removeFile($envFile);
            $this->removeFile(base_dir() . DS . '.env.staging');
        }
    }

    public function testExecUsesTheEnvFileOfEnvConfigWithoutAppEnv(): void
    {
        $envFile = base_dir() . DS . '.env.testing';
        $envConfig = base_dir() . DS . 'shared' . DS . 'config' . DS . 'env.php';
        $content = file_get_contents($envFile);

        putenv('APP_ENV');

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => 'testing'];\n");

            $this->command->setHelperSet(new HelperSet(['question' => new QuestionHelper()]));
            $this->tester->setInputs(['no']);
            $this->tester->execute([]);

            $this->assertStringContainsString('existing .env.testing', $this->tester->getDisplay());
            $this->assertStringContainsString('Operation was canceled!', $this->tester->getDisplay());
        } finally {
            $this->removeFile($envConfig);
            $this->removeFile(base_dir() . DS . '.env');

            $this->assertSame($content, file_get_contents($envFile));
        }
    }

    public function testExecCreatesTheEnvFileForAnEmptyEnvConfig(): void
    {
        $envFile = base_dir() . DS . '.env';
        $envConfig = base_dir() . DS . 'shared' . DS . 'config' . DS . 'env.php';

        $this->assertFileDoesNotExist($envFile);

        putenv('APP_ENV');

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => ''];\n");

            $this->tester->execute([]);

            $this->assertStringContainsString('.env is successfully generated', $this->tester->getDisplay());
            $this->assertFileExists($envFile);
        } finally {
            $this->removeFile($envConfig);
            $this->removeFile($envFile);
        }
    }

    public function testExecCreatesTheProductionEnvFileForTheEnvOptionOverAppEnv(): void
    {
        $envFile = base_dir() . DS . '.env';

        $this->assertFileDoesNotExist($envFile);

        putenv('APP_ENV=staging');

        try {
            $this->addEnvOption();

            $this->tester->execute(['--env' => 'production']);

            $this->assertStringContainsString('.env is successfully generated', $this->tester->getDisplay());
            $this->assertFileDoesNotExist(base_dir() . DS . '.env.staging');
        } finally {
            $this->removeFile($envFile);
            $this->removeFile(base_dir() . DS . '.env.staging');
        }
    }

    public function testExecThrowsForAnInvalidEnvOption(): void
    {
        $this->addEnvOption();

        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('The environment name `../staging` is not valid.');

        try {
            $this->tester->execute(['--env' => '../staging']);
        } finally {
            $created = file_exists(base_dir() . DS . '.env');
            $this->removeFile(base_dir() . DS . '.env');

            $this->assertFalse($created);
        }
    }

    public function testExecShowsErrorWhenEnvExampleMissing(): void
    {
        $envExample = base_dir() . DS . '.env.example';
        $backup = $envExample . '.' . uniqid('bak', true);
        $existed = file_exists($envExample);

        if ($existed) {
            rename($envExample, $backup);
        }

        try {
            $this->tester->execute([]);

            $output = $this->tester->getDisplay();
            $this->assertStringContainsString('.env.example file not found', $output);
            $this->assertStringNotContainsString('.env is successfully generated', $output);
            $this->assertSame(Command::FAILURE, $this->tester->getStatusCode());
        } finally {
            if ($existed && file_exists($backup)) {
                rename($backup, $envExample);
            }
        }
    }

    /**
     * Adds the global --env option to the command, as the console boot does
     */
    private function addEnvOption(): void
    {
        $application = new Application();
        $application->getDefinition()->addOption(new InputOption('env', null, InputOption::VALUE_REQUIRED));
        $application->addCommand($this->command);
    }
}
