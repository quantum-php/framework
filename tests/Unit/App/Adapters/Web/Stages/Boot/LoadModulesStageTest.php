<?php

namespace Quantum\Tests\Unit\App\Adapters\Web\Stages\Boot;

use Quantum\App\Adapters\Web\Stages\Runtime\ResolveRouteStage;
use Quantum\App\Adapters\Web\Stages\Boot\LoadModulesStage;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\App\Adapters\Web\WebContext;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Module\ModuleLoader;
use Quantum\Router\MatchedRoute;
use Quantum\App\App;
use Quantum\Di\Di;

class LoadModulesStageTest extends AppTestCase
{
    #[DataProvider('langTokenUris')]
    public function testLoadModulesStageGivesTheLangTokenTheSupportedLanguages(string $uri, ?string $lang): void
    {
        $this->buildRoutes('@lang?/posts');

        $this->assertNotNull($this->matchRoute($uri));

        $this->assertSame($lang, route_token('lang'));

        $this->assertSame([], route_params());
    }

    public static function langTokenUris(): array
    {
        return [
            'first language' => ['/test/en/posts', 'en'],
            'second language' => ['/test/es/posts', 'es'],
            'no language' => ['/test/posts', null],
        ];
    }

    public function testLoadModulesStageLangTokenDoesNotMatchAnUnsupportedLanguage(): void
    {
        $this->buildRoutes('@lang?/posts');

        $this->assertNull($this->matchRoute('/test/am/posts'));
    }

    public function testLoadModulesStageReadsTheLanguagesFromTheLangConfig(): void
    {
        $this->buildRoutes('@lang?/posts', ['am']);

        $this->assertNotNull($this->matchRoute('/test/am/posts'));

        $this->assertSame('am', route_token('lang'));

        $this->assertNull($this->matchRoute('/test/en/posts'));
    }

    public function testLoadModulesStageKeepsPatternLanguageSegmentsAsParams(): void
    {
        $this->buildRoutes('[:alpha:2]?/posts');

        $this->assertNotNull($this->matchRoute('/test/am/posts'));

        $this->assertSame(['am'], array_values(route_params()));

        $this->assertNull(route_token('lang'));
    }

    /**
     * Runs the stage in a new app context, with one route in the Test module
     * @param array<string>|null $supported
     */
    private function buildRoutes(string $pattern, ?array $supported = null): void
    {
        $context = $this->createContext();

        Di::register(ModuleLoader::class);

        $this->setPrivateProperty(Di::get(ModuleLoader::class), 'moduleRouteClosures', [
            'Test' => function ($route) use ($pattern): void {
                $route->get($pattern, 'PostController', 'posts');
            },
        ]);

        if ($supported !== null) {
            config()->set('lang.supported', $supported);
        }

        (new LoadModulesStage())->process($context);
    }

    private function matchRoute(string $uri): ?MatchedRoute
    {
        request()->create('GET', $uri);

        (new ResolveRouteStage())->process(new WebContext(App::getContext()));

        return request()->getMatchedRoute();
    }
}
