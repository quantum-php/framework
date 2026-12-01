<?php

namespace Quantum\Tests\Unit\App\Adapters\Console\Stages\Boot;

use Quantum\Tests\Unit\App\Adapters\Console\Stages\ConsoleStageTestCase;
use Quantum\App\Adapters\Console\Stages\Boot\ResolveEnvironmentStage;
use Symfony\Component\Console\Input\InputInterface;
use Quantum\Environment\Exceptions\EnvException;
use Quantum\Tests\Helpers\UsesTemporaryAppRoot;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Input\ArgvInput;
use Quantum\App\Stages\Boot\LoadHelpersStage;
use Dotenv\Exception\InvalidFileException;
use Symfony\Component\Console\Application;
use Quantum\Environment\Environment;
use Quantum\Console\CliCommand;
use Quantum\App\Enums\AppType;
use Quantum\Di\Di;

class ResolveEnvironmentStageTest extends ConsoleStageTestCase
{
    use UsesTemporaryAppRoot;

    public function setUp(): void
    {
        // A console context without a booted app, so no environment is registered yet
        $this->context = $this->createContext(AppType::CONSOLE);

        (new LoadHelpersStage())->process($this->context);
    }

    public function tearDown(): void
    {
        $this->clearAppContext();
        $this->removeTemporaryAppRoot();
    }

    public function testResolveEnvironmentStageDoesNothingWhenTheEnvFileLoads(): void
    {
        $context = $this->createConsoleContext(['command' => 'needs:env'], $this->createApplication());

        (new ResolveEnvironmentStage())->process($context);

        $this->assertFalse($context->isStopped());
    }

    public function testResolveEnvironmentStageRegistersTheEnvironment(): void
    {
        $context = $this->createConsoleContext(['command' => 'needs:env'], $this->createApplication());

        (new ResolveEnvironmentStage())->process($context);

        $this->assertTrue(Di::has(Environment::class));
        $this->assertSame('testing', Di::get(Environment::class)->getAppEnv());
    }

    public function testResolveEnvironmentStageLoadsTheEnvironmentOfTheEnvOption(): void
    {
        $context = $this->createConsoleContext(['command' => 'needs:env', '--env' => 'staging'], $this->createApplication());

        copy($this->appBaseDir() . DS . '.env.testing', $this->appBaseDir() . DS . '.env.staging');

        (new ResolveEnvironmentStage())->process($context);

        $this->assertSame('staging', Di::get(Environment::class)->getAppEnv());
    }

    public function testResolveEnvironmentStageIgnoresAnEmptyEnvOption(): void
    {
        $context = $this->createConsoleContext(['command' => 'needs:env', '--env' => ''], $this->createApplication());

        (new ResolveEnvironmentStage())->process($context);

        $this->assertSame('testing', Di::get(Environment::class)->getAppEnv());
    }

    public function testResolveEnvironmentStageAddsTheEnvOption(): void
    {
        $context = $this->createConsoleContext(['command' => 'needs:env'], $this->createApplication());

        (new ResolveEnvironmentStage())->process($context);

        $this->assertTrue(Di::get(Application::class)->getDefinition()->hasOption('env'));
    }

    public function testResolveEnvironmentStageReadsTheCommandAfterTheEnvValue(): void
    {
        Di::set(Application::class, $this->createApplication());
        Di::set(InputInterface::class, new ArgvInput(['qt', '--env', 'staging', 'needs:env']));

        copy($this->appBaseDir() . DS . '.env.testing', $this->appBaseDir() . DS . '.env.staging');

        (new ResolveEnvironmentStage())->process($this->context);

        $this->assertSame('needs:env', Di::get(InputInterface::class)->getFirstArgument());
        $this->assertSame('staging', Di::get(Environment::class)->getAppEnv());
    }

    #[DataProvider('commandsThatRunWithoutTheEnvironment')]
    public function testResolveEnvironmentStageStopsTheBootWhenTheEnvFileIsMissing(string $commandName): void
    {
        $context = $this->createConsoleContext(['command' => $commandName], $this->createApplication());

        $this->withoutEnvironmentFile(function () use ($context): void {
            (new ResolveEnvironmentStage())->process($context);
        });

        $this->assertTrue($context->isStopped());
    }

    #[DataProvider('commandsThatRunWithoutTheEnvironment')]
    public function testResolveEnvironmentStageStopsTheBootWhenTheEnvFileIsMalformed(string $commandName): void
    {
        $context = $this->createConsoleContext(['command' => $commandName], $this->createApplication());

        $this->withEnvironmentFileContent("APP_NAME=two words here\n", function () use ($context): void {
            (new ResolveEnvironmentStage())->process($context);
        });

        $this->assertTrue($context->isStopped());
    }

    /**
     * @param array<string, string> $input
     */
    #[DataProvider('inputsThatNeedTheEnvironment')]
    public function testResolveEnvironmentStageThrowsTheEnvExceptionWhenTheEnvFileIsMissing(array $input): void
    {
        $context = $this->createConsoleContext($input, $this->createApplication());

        $this->withoutEnvironmentFile(function () use ($context): void {
            try {
                (new ResolveEnvironmentStage())->process($context);

                $this->fail('The command needs the environment, so the boot must fail.');
            } catch (EnvException $exception) {
                $this->assertFalse($context->isStopped());
            }
        });
    }

    /**
     * @param array<string, string> $input
     */
    #[DataProvider('inputsThatNeedTheEnvironment')]
    public function testResolveEnvironmentStageThrowsTheParseExceptionWhenTheEnvFileIsMalformed(array $input): void
    {
        $context = $this->createConsoleContext($input, $this->createApplication());

        $this->withEnvironmentFileContent("APP_NAME=two words here\n", function () use ($context): void {
            try {
                (new ResolveEnvironmentStage())->process($context);

                $this->fail('The command needs the environment, so the boot must fail.');
            } catch (InvalidFileException $exception) {
                $this->assertFalse($context->isStopped());
            }
        });
    }

    /**
     * @return array<string, array{string}>
     */
    public static function commandsThatRunWithoutTheEnvironment(): array
    {
        return [
            'a CliCommand that does not require the environment' => ['no:env'],
            'list' => ['list'],
            'help' => ['help'],
        ];
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function inputsThatNeedTheEnvironment(): array
    {
        return [
            'a CliCommand that requires the environment' => [['command' => 'needs:env']],
            'an unknown command' => [['command' => 'unknown:command']],
            'no command' => [[]],
        ];
    }

    public function testHidingTheEnvironmentFileLeavesTheSharedTestAppUntouched(): void
    {
        $this->withoutEnvironmentFile(function (): void {
            $this->assertFileDoesNotExist(base_dir() . DS . '.env.testing');
            $this->assertFileExists(PROJECT_ROOT . DS . '.env.testing');
        });
    }

    /**
     * An application with a CliCommand that requires the environment and one that does not
     */
    private function createApplication(): Application
    {
        $application = new Application();

        foreach (['needs:env' => true, 'no:env' => false] as $commandName => $requiresEnvironment) {
            $application->addCommand(new class ($commandName, $requiresEnvironment) extends CliCommand {
                public function __construct(string $commandName, bool $requiresEnvironment)
                {
                    $this->name = $commandName;
                    $this->requiresEnvironment = $requiresEnvironment;

                    parent::__construct();
                }

                public function exec(): void
                {
                }
            });
        }

        return $application;
    }

    /**
     * Hides the environment file of the test app for the duration of the callback
     */
    private function withoutEnvironmentFile(callable $test): void
    {
        $file = $this->appBaseDir() . DS . '.env.testing';
        $hidden = $file . '.hidden';

        $this->assertTrue(rename($file, $hidden));

        try {
            $test();
        } finally {
            rename($hidden, $file);
        }
    }

    /**
     * Replaces the content of the environment file of the test app for the duration of the callback
     */
    private function withEnvironmentFileContent(string $content, callable $test): void
    {
        $file = $this->appBaseDir() . DS . '.env.testing';
        $backup = $file . '.backup';

        $this->assertTrue(rename($file, $backup));

        try {
            $this->assertNotFalse(file_put_contents($file, $content));

            $test();
        } finally {
            if (is_file($file)) {
                unlink($file);
            }

            rename($backup, $file);
        }
    }
}
