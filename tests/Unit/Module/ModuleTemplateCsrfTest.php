<?php

namespace Quantum\Tests\Unit\Module;

use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\RouteBuilder;
use Quantum\Router\Route;
use Quantum\Csrf\Csrf;

class ModuleTemplateCsrfTest extends AppTestCase
{
    public function testDemoApiWriteRoutesSwitchCsrfOff(): void
    {
        foreach (['DemoApiSingle', 'DemoApiMulti'] as $module) {
            $writeRoutes = $this->writeRoutes($module);

            $this->assertNotEmpty($writeRoutes, $module);

            foreach ($writeRoutes as $route) {
                $this->assertFalse($route->getCsrf(), $module . ' ' . $route->getPattern());
            }
        }
    }

    public function testDefaultApiHasNoWriteRoutes(): void
    {
        $this->assertSame([], $this->writeRoutes('DefaultApi'));
    }

    public function testWebTemplateWriteRoutesKeepCsrfChecked(): void
    {
        foreach (['DemoWebSingle', 'DemoWebMulti', 'Toolkit'] as $module) {
            $writeRoutes = $this->writeRoutes($module);

            $this->assertNotEmpty($writeRoutes, $module);

            foreach ($writeRoutes as $route) {
                $this->assertNull($route->getCsrf(), $module . ' ' . $route->getPattern());
            }
        }
    }

    public function testApiTemplateControllersDoNotUseTheDeprecatedProperty(): void
    {
        foreach (glob(dirname(__DIR__, 3) . '/src/Module/Templates/*/src/Controllers/*.tpl') as $file) {
            $this->assertStringNotContainsString('csrfVerification', file_get_contents($file), $file);
        }
    }

    /**
     * @return Route[]
     */
    private function writeRoutes(string $module): array
    {
        $routesClosure = require dirname(__DIR__, 3) . '/src/Module/Templates/' . $module . '/src/routes/routes.php.tpl';

        $routes = (new RouteBuilder())->build([$module => $routesClosure], [])->all();

        return array_values(array_filter($routes, function (Route $route): bool {
            return array_intersect($route->getMethods(), Csrf::METHODS) !== [];
        }));
    }
}
