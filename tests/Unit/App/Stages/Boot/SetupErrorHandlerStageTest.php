<?php

namespace Quantum\Tests\Unit\App\Stages\Boot;

use Quantum\App\Stages\Boot\SetupErrorHandlerStage;
use Quantum\App\Stages\Boot\LoadEnvironmentStage;
use Quantum\App\Stages\Boot\LoadAppConfigStage;
use Quantum\App\Stages\Boot\LoadHelpersStage;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Tracer\ErrorHandler;
use Quantum\Logger\Logger;
use Quantum\Di\Di;

class SetupErrorHandlerStageTest extends AppTestCase
{
    /** @var array<int, string> */
    private array $events = [];

    public function setUp(): void
    {
        $this->context = $this->createContext();

        (new LoadHelpersStage())->process($this->context);
        (new LoadEnvironmentStage())->process($this->context);
        (new LoadAppConfigStage())->process($this->context);
    }

    public function tearDown(): void
    {
        if (file_exists(PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php')) {
            unlink(PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php');
        }

        $this->removeFrameworkErrorHandlers();
        config()->flush();
        $this->clearAppContext();
    }

    public function testSetupErrorHandlerStageRegistersHandlers(): void
    {
        $stage = new SetupErrorHandlerStage();
        $stage->process($this->context);

        $errorHandler = set_error_handler(function () {
        });
        restore_error_handler();

        $this->assertNotNull($errorHandler);
    }

    public function testSetupErrorHandlerStageReportsTheEnvConfigDeprecationAfterTheSetup(): void
    {
        file_put_contents(PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php', "<?php\n\nreturn ['app_env' => 'testing'];\n");
        config()->set('app.debug', true);

        $this->processWithRecordingHandler();

        $this->assertCount(2, $this->events);
        $this->assertSame('setup', $this->events[0]);
        $this->assertStringStartsWith(E_USER_DEPRECATED . ': shared/config/env.php is deprecated', $this->events[1]);
        $this->assertStringContainsString('APP_ENV', $this->events[1]);
        $this->assertStringContainsString('--env', $this->events[1]);
    }

    public function testSetupErrorHandlerStageReportsNothingOutsideDebugMode(): void
    {
        file_put_contents(PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php', "<?php\n\nreturn ['app_env' => 'testing'];\n");
        config()->set('app.debug', false);

        $this->processWithRecordingHandler();

        $this->assertSame(['setup'], $this->events);
    }

    public function testSetupErrorHandlerStageReportsNothingWithoutEnvConfig(): void
    {
        config()->set('app.debug', true);

        $this->processWithRecordingHandler();

        $this->assertSame(['setup'], $this->events);
    }

    /**
     * Runs the stage with an error handler that records its setup instead of installing itself,
     * while the test records the PHP errors
     */
    private function processWithRecordingHandler(): void
    {
        $events = &$this->events;

        Di::set(ErrorHandler::class, new class ($events) extends ErrorHandler {
            /** @var array<int, string> */
            private array $events;

            /**
             * @param array<int, string> $events
             */
            public function __construct(array &$events)
            {
                parent::__construct();
                $this->events = &$events;
            }

            public function setup(Logger $logger): void
            {
                $this->events[] = 'setup';
            }
        });

        set_error_handler(function (int $severity, string $message) use (&$events): bool {
            $events[] = $severity . ': ' . $message;
            return true;
        });

        try {
            (new SetupErrorHandlerStage())->process($this->context);
        } finally {
            restore_error_handler();
        }
    }
}
