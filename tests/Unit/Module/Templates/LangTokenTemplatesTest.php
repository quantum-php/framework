<?php

namespace Quantum\Tests\Unit\Module\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\RouteCollection;
use Quantum\Router\RouteBuilder;
use Quantum\Router\MatchedRoute;
use Quantum\Router\RouteFinder;
use Quantum\Router\RouteToken;

class LangTokenTemplatesTest extends AppTestCase
{
    private const UUID = '9b2f7c1e-4d3a-4f6b-8a5e-1c2d3e4f5a6b';

    #[DataProvider('templateProvider')]
    public function testTemplateRoutesDeclareTheLanguageWithTheToken(string $template): void
    {
        foreach ($this->buildRoutes($template)->all() as $route) {
            $this->assertStringStartsWith('/@lang?', $route->getPattern());

            $this->assertStringNotContainsString('[:alpha:2]', $route->getPattern());
        }
    }

    #[DataProvider('templateProvider')]
    public function testTemplatePostRouteMatchesOnlySupportedLanguages(string $template): void
    {
        $routes = $this->buildRoutes($template);

        foreach (['/en/post/' => ['lang' => 'en'], '/es/post/' => ['lang' => 'es'], '/post/' => []] as $path => $tokens) {
            $matchedRoute = $this->matchRoute($routes, $path . self::UUID);

            $this->assertNotNull($matchedRoute, $path);
            $this->assertSame('post', $matchedRoute->getRoute()->getAction());
            $this->assertSame($tokens, array_filter($matchedRoute->getTokens()));
            $this->assertSame(['uuid' => self::UUID], $matchedRoute->getParams());
        }

        $this->assertNull($this->matchRoute($routes, '/am/post/' . self::UUID));
    }

    /**
     * Actions receive the route params by position, so an extra parameter shifts the others
     */
    #[DataProvider('templateProvider')]
    public function testTemplateActionsTakeOnlyTheRouteParams(string $template): void
    {
        $checked = 0;

        foreach ($this->buildRoutes($template)->all() as $route) {
            $controller = basename(str_replace('\\', '/', (string) $route->getController()));
            $action = $controller . '::' . $route->getAction();

            $found = preg_match(
                '/function ' . $route->getAction() . '\(([^)]*)\)/',
                (string) file_get_contents($this->templateDir($template) . '/src/Controllers/' . $controller . '.php.tpl'),
                $signature
            );

            $this->assertSame(1, $found, $action);

            preg_match_all('/\??string (\$\w+)/', $signature[1], $arguments);

            // Some actions read their token or code with route_param() instead
            if ($arguments[1] === [] && !in_array('uuid', $route->getParamNames(), true)) {
                continue;
            }

            $this->assertCount(count($route->getParamNames()), $arguments[1], $action);

            $checked++;
        }

        $this->assertGreaterThan(0, $checked);
    }

    /**
     * Covers the OpenApi controllers too: no route uses them, they only document the actions
     */
    #[DataProvider('templateProvider')]
    public function testTemplateControllersTakeNoLangArgument(string $template): void
    {
        $controllers = $this->templateDir($template) . '/src/Controllers';

        $files = array_merge(
            glob($controllers . '/*.php.tpl') ?: [],
            glob($controllers . '/OpenApi/*.php.tpl') ?: []
        );

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/function \w+\([^)]*\$lang\b/', (string) file_get_contents($file), $file);
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function templateProvider(): array
    {
        return [
            'demo-web-single' => ['DemoWebSingle'],
            'demo-web' => ['DemoWebMulti'],
            'demo-api-single' => ['DemoApiSingle'],
            'demo-api' => ['DemoApiMulti'],
        ];
    }

    private function buildRoutes(string $template): RouteCollection
    {
        $closure = require $this->templateDir($template) . '/src/routes/routes.php.tpl';

        return (new RouteBuilder(new RouteToken('@lang', ['en', 'es'])))->build(
            ['Demo' => $closure],
            ['Demo' => ['prefix' => '']]
        );
    }

    private function matchRoute(RouteCollection $routes, string $uri): ?MatchedRoute
    {
        request()->create('GET', $uri);

        return (new RouteFinder($routes))->find(request());
    }

    private function templateDir(string $template): string
    {
        return dirname(__DIR__, 4) . '/src/Module/Templates/' . $template;
    }
}
