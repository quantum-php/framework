<?php

namespace Quantum\Tests\Unit\Module;

use Quantum\Module\Exceptions\ModuleException;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Module\ModuleManager;
use ReflectionProperty;
use Quantum\App\App;
use TypeError;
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

        $moduleManager->create();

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

    #[DataProvider('webDemoTemplates')]
    public function testModuleFromDemoWebTemplateHasNoPrefix(string $template): void
    {
        (new ModuleManager('Web', $template, true))->create();

        $modules = $this->fs->require($this->modulesConfigPath);

        $this->assertSame('', $modules['Web']['prefix']);
    }

    public function testCreateRefusesASecondModuleWithoutPrefix(): void
    {
        (new ModuleManager('Web', 'DemoWebMulti', true))->create();

        $this->expectException(ModuleException::class);

        $this->expectExceptionMessage('A module or prefix named `Web` already exists');

        (new ModuleManager('Blog', 'DemoWebMulti', true))->create();
    }

    public function testRefusedModuleWithoutPrefixWritesNothing(): void
    {
        (new ModuleManager('Web', 'DemoWebMulti', true))->create();

        $configBefore = $this->fs->get($this->modulesConfigPath);

        try {
            (new ModuleManager('Blog', 'DemoWebMulti', true))->create();
        } catch (ModuleException) {
            // The refusal itself is checked by testCreateRefusesASecondModuleWithoutPrefix
        }

        $this->assertFalse($this->fs->isDirectory($this->modulePath('Blog')));

        $this->assertSame($configBefore, $this->fs->get($this->modulesConfigPath));
    }

    public function testCreateRefusesAModuleWithTheSameName(): void
    {
        (new ModuleManager('Api', 'DefaultApi', true))->create();

        $this->expectException(ModuleException::class);

        $this->expectExceptionMessage('A module or prefix named `Api` already exists');

        (new ModuleManager('Api', 'DefaultApi', true))->create();
    }

    public function testRefusedModuleWithTheSameNameKeepsItsFiles(): void
    {
        (new ModuleManager('Api', 'DefaultApi', true))->create();

        $controller = $this->modulePath('Api') . DS . 'Controllers' . DS . 'MainController.php';

        $this->fs->put($controller, '<?php // edited');

        try {
            (new ModuleManager('Api', 'DefaultApi', true))->create();
        } catch (ModuleException) {
            // The refusal itself is checked by testCreateRefusesAModuleWithTheSameName
        }

        $this->assertSame('<?php // edited', $this->fs->get($controller));
    }

    public function testCreateRefusesAnExistingFolderWithoutConfig(): void
    {
        $this->fs->makeDirectory($this->modulePath('Api'));

        $this->expectException(ModuleException::class);

        $this->expectExceptionMessage('The directory `' . $this->modulePath('Api') . '` already exists');

        (new ModuleManager('Api', 'DefaultApi', true))->create();
    }

    public function testCreateRefusesAnExistingAssetsFolderWithoutModule(): void
    {
        $this->fs->makeDirectory(assets_dir() . DS . 'Web');

        $this->expectException(ModuleException::class);

        $this->expectExceptionMessage('The directory `' . assets_dir() . DS . 'Web` already exists');

        (new ModuleManager('Web', 'DefaultWeb', true, true))->create();
    }

    public function testRefusedExistingFolderKeepsItsFilesAndConfig(): void
    {
        $this->fs->makeDirectory($this->modulePath('Api'));

        $this->fs->put($this->modulePath('Api') . DS . 'notes.txt', 'mine');

        $configBefore = $this->fs->get($this->modulesConfigPath);

        try {
            (new ModuleManager('Api', 'DefaultApi', true))->create();
        } catch (ModuleException) {
            // The refusal itself is checked by testCreateRefusesAnExistingFolderWithoutConfig
        }

        $this->assertSame(['notes.txt'], array_values(array_diff(scandir($this->modulePath('Api')), ['.', '..'])));

        $this->assertSame($configBefore, $this->fs->get($this->modulesConfigPath));
    }

    public function testCreateWithIncompleteCopyFails(): void
    {
        $this->expectException(ModuleException::class);

        $this->expectExceptionMessage('Module creation incomplete: missing files.');

        $this->incompleteCopyModuleManager()->create();
    }

    public function testCreateWithIncompleteCopyLeavesNoModule(): void
    {
        $configBefore = $this->fs->get($this->modulesConfigPath);

        try {
            $this->incompleteCopyModuleManager()->create();
        } catch (ModuleException) {
            // The failure itself is checked by testCreateWithIncompleteCopyFails
        }

        $this->assertFalse($this->fs->isDirectory($this->modulePath('Api')));

        $this->assertSame($configBefore, $this->fs->get($this->modulesConfigPath));
    }

    public function testCreateThatFailsWithAnErrorLeavesNoModule(): void
    {
        $configBefore = $this->fs->get($this->modulesConfigPath);

        $moduleManager = Mockery::mock(ModuleManager::class, ['Api', 'DefaultApi', true])->makePartial();

        $moduleManager->shouldAllowMockingProtectedMethods();

        $moduleManager->shouldReceive('verifyModuleFilesCreated')->andThrow(new TypeError('Failed while writing'));

        try {
            $moduleManager->create();
        } catch (TypeError) {
            // An Error, not an Exception, must not leave the copied files behind either
        }

        $this->assertFalse($this->fs->isDirectory($this->modulePath('Api')));

        $this->assertSame($configBefore, $this->fs->get($this->modulesConfigPath));
    }

    public function testCreateFailsWhenTheModuleConfigCannotBeWritten(): void
    {
        $this->expectException(ModuleException::class);

        $this->expectExceptionMessage('Failed to update the module config file');

        $this->unwritableConfigModuleManager()->create();
    }

    public function testModuleWhoseConfigCannotBeWrittenIsRemoved(): void
    {
        $configBefore = $this->fs->get($this->modulesConfigPath);

        try {
            $this->unwritableConfigModuleManager()->create();
        } catch (ModuleException) {
            // The failure itself is checked by testCreateFailsWhenTheModuleConfigCannotBeWritten
        }

        $this->assertFalse($this->fs->isDirectory($this->modulePath('Api')));

        $this->assertSame($configBefore, $this->fs->get($this->modulesConfigPath));
    }

    public function testCreateWithIncompleteCopyLeavesNoAssets(): void
    {
        try {
            $this->incompleteCopyModuleManager('Web', 'DefaultWeb', true)->create();
        } catch (ModuleException) {
            // The failure itself is checked by testCreateWithIncompleteCopyFails
        }

        $this->assertFalse($this->fs->isDirectory($this->modulePath('Web')));

        $this->assertFalse($this->fs->isDirectory(assets_dir() . DS . 'Web'));
    }

    public function testInvalidTemplate(): void
    {
        $moduleManager = new ModuleManager('NotExists', 'notExists', 'yes', false);

        $this->expectException(Exception::class);

        $moduleManager->create();
    }

    #[DataProvider('renamedDemoTemplates')]
    public function testRenamedDemoTemplateNoLongerExists(string $template): void
    {
        $this->expectException(ModuleException::class);

        $this->expectExceptionMessage('Template `' . $template . '` does not exist');

        (new ModuleManager('Api', $template, true))->create();
    }

    public static function webDemoTemplates(): array
    {
        return [
            'DemoWebSingle' => ['DemoWebSingle'],
            'DemoWebMulti' => ['DemoWebMulti'],
        ];
    }

    public static function renamedDemoTemplates(): array
    {
        return [
            'DemoWeb' => ['DemoWeb'],
            'DemoApi' => ['DemoApi'],
        ];
    }

    public function tearDown(): void
    {
        $moduleConfigs = $this->fs->require($this->modulesConfigPath);

        foreach (['Api', 'Web', 'Blog'] as $module) {
            $modulePath = $this->modulePath($module);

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

            if ($this->fs->isDirectory(assets_dir() . DS . $module)) {
                deleteDirectoryWithFiles(assets_dir() . DS . $module);
            }
        }

        parent::tearDown();
    }

    private function modulePath(string $module): string
    {
        return App::getBaseDir() . DS . 'modules' . DS . $module;
    }

    /**
     * A module manager whose file system writes every file except shared/config/modules.php
     */
    private function unwritableConfigModuleManager(): ModuleManager
    {
        $moduleManager = new ModuleManager('Api', 'DefaultApi', true);

        $realFs = $this->fs;

        $fs = Mockery::mock($realFs);

        $fs->shouldReceive('put')->andReturnUsing(function (string $filename, $content) use ($realFs) {
            return $filename === $this->modulesConfigPath ? false : $realFs->put($filename, $content);
        });

        $property = new ReflectionProperty(ModuleManager::class, 'fs');

        $property->setValue($moduleManager, $fs);

        return $moduleManager;
    }

    private function incompleteCopyModuleManager(string $module = 'Api', string $template = 'DefaultApi', bool $withAssets = false): ModuleManager
    {
        $moduleManager = Mockery::mock(ModuleManager::class, [$module, $template, true, $withAssets])->makePartial();

        $moduleManager->shouldAllowMockingProtectedMethods();

        $moduleManager->shouldReceive('verifyModuleFilesCreated')->andReturn(false);

        return $moduleManager;
    }
}
