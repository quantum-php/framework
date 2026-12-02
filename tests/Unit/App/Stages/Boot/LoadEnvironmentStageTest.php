<?php

namespace Quantum\Tests\Unit\App\Stages\Boot;

use Quantum\App\Stages\Boot\LoadEnvironmentStage;
use Quantum\App\Stages\Boot\LoadHelpersStage;
use Quantum\Environment\Environment;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Di\Di;

class LoadEnvironmentStageTest extends AppTestCase
{
    public function setUp(): void
    {
        $this->context = $this->createContext();

        (new LoadHelpersStage())->process($this->context);
    }

    public function tearDown(): void
    {
        $this->clearAppContext();
    }

    public function testLoadEnvironmentStageLoadsEnvVars(): void
    {
        $stage = new LoadEnvironmentStage();
        $stage->process($this->context);

        $this->assertSame('testing', environment()->getAppEnv());
        $this->assertNotEmpty(env('APP_KEY'));
    }

    public function testLoadEnvironmentStageKeepsTheEnvironmentAlreadyRegistered(): void
    {
        $environment = new Environment();
        $environment->load();

        Di::set(Environment::class, $environment);

        (new LoadEnvironmentStage())->process($this->context);

        $this->assertSame($environment, Di::get(Environment::class));
    }

    public function testLoadEnvironmentStageLoadsTheEnvironmentRegisteredButNotLoaded(): void
    {
        $environment = new Environment();

        Di::set(Environment::class, $environment);

        (new LoadEnvironmentStage())->process($this->context);

        $this->assertSame($environment, Di::get(Environment::class));
        $this->assertSame('testing', $environment->getAppEnv());
        $this->assertNotEmpty($environment->getValue('APP_KEY'));
    }
}
