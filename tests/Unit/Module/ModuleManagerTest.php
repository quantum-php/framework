<?php

namespace Quantum\Tests\Unit\Module;

use Quantum\Tests\Unit\AppTestCase;
use Quantum\Module\ModuleManager;
use Quantum\App\App;
use Exception;
use Mockery;

class ModuleManagerTest extends AppTestCase
{
    private string $modulesConfigPath;

    public function setUp(): void
    {
        parent::setUp();

        $this->modulesConfigPath = App::getBaseDir() . DS . 'shared' . DS . 'config' . DS . 'modules.php';
    }

    public function testCreateModule(): void
    {
        $moduleManager = new ModuleManager('Api', 'DefaultApi', 'yes', false);

        $moduleManager->writeContents();

        $moduleManager->addModuleConfig();

        $modules = $this->fs->require($this->modulesConfigPath);

        $this->assertEquals('Api', $moduleManager->getModuleName());

        $this->assertArrayHasKey('Api', $modules);

        $this->assertEquals('api', $modules['Api']['prefix']);

        $this->assertFalse($this->fs->exists(App::getBaseDir() . DS . 'modules' . DS . 'Api' . DS . 'config' . DS . 'cors.php'));

        $mainController = new \Quantum\Tests\_root\modules\Api\Controllers\MainController();

        $response = response();

        $mainController->index($response);

        $result = json_decode($response->getContent());

        $this->assertEquals('success', $result->status);

        $this->assertEquals('Api module.', $result->message);
    }

    public function testModuleFromDemoWebTemplateHasNoPrefix(): void
    {
        $moduleManager = new ModuleManager('Web', 'DemoWeb', true);

        $moduleManager->writeContents();

        $moduleManager->addModuleConfig();

        $modules = $this->fs->require($this->modulesConfigPath);

        $this->assertSame('', $modules['Web']['prefix']);
    }

    public function testAddModuleConfigWithoutModule(): void
    {
        $moduleManager = new ModuleManager('Api', 'DefaultApi', 'yes', false);

        $this->expectException(Exception::class);

        $this->expectExceptionMessage('Module directory does not exist, skipping config update.');

        $moduleManager->addModuleConfig();
    }

    public function testIncompleteCopyTemplates(): void
    {
        $moduleManager = Mockery::mock(ModuleManager::class, ['Api', 'DefaultApi', 'yes', false])->makePartial();

        $moduleManager->shouldAllowMockingProtectedMethods();

        $moduleManager->shouldReceive('verifyModuleFilesCreated')->andReturn(false);

        $this->expectException(Exception::class);

        $this->expectExceptionMessage('Module creation incomplete: missing files.');

        $moduleManager->writeContents();
    }

    public function testInvalidTemplate(): void
    {
        $moduleManager = new ModuleManager('NotExists', 'notExists', 'yes', false);

        $this->expectException(Exception::class);

        $moduleManager->writeContents();
    }

    public function tearDown(): void
    {
        $moduleConfigs = $this->fs->require($this->modulesConfigPath);

        foreach (['Api', 'Web'] as $module) {
            $modulePath = App::getBaseDir() . DS . 'modules' . DS . $module;

            if (isset($moduleConfigs[$module])) {
                unset($moduleConfigs[$module]);

                $this->fs->put(
                    $this->modulesConfigPath,
                    "<?php\n\nreturn " . export($moduleConfigs) . ";\n"
                );
            }

            if ($this->fs->isDirectory($modulePath)) {
                deleteDirectoryWithFiles($modulePath);
            }
        }

        parent::tearDown();
    }
}
