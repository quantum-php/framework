<?php

namespace Quantum\Tests\Unit\Lang\Factories;

use Quantum\Lang\Adapters\GoogleTranslateAdapter;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Lang\Exceptions\LangException;
use Quantum\Lang\Factories\LangFactory;
use Quantum\Lang\Adapters\DeepLAdapter;
use Quantum\Lang\Adapters\FileAdapter;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\RouteBuilder;
use Quantum\Lang\Enums\LangType;
use Quantum\Router\RouteFinder;
use Quantum\Router\RouteToken;
use Quantum\Lang\Lang;
use Quantum\Di\Di;

class LangFactoryTest extends AppTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        $this->resetLangFactory();
    }

    public function testLangFactoryGetLangInstance(): void
    {
        $lang = LangFactory::get();

        $this->assertInstanceOf(Lang::class, $lang);

        $this->assertEquals('en', $lang->getLang());
    }

    public function testLangFactoryGetReturnsSameInstance(): void
    {
        $first = LangFactory::get();

        $second = LangFactory::get();

        $this->assertSame($first, $second);
    }

    public function testLangFactoryTakesTheAdapterAsCaseOrText(): void
    {
        $this->assertSame(LangFactory::get(LangType::FILE), LangFactory::get('file'));
    }

    public function testLangFactoryResolvesFileAdapter(): void
    {
        $lang = LangFactory::get();

        $this->assertInstanceOf(FileAdapter::class, $lang->getAdapter());
    }

    public function testLangFactoryResolvesDeepLAdapter(): void
    {
        config()->set('lang', [
            'default' => 'deepl',
            'default_locale' => 'en',
            'file' => [],
            'deepl' => [
                'auth_key' => 'test-auth-key',
            ],
            'google_translate' => [
                'api_key' => 'test-api-key',
            ],
            'supported' => ['en', 'es'],
        ]);

        $this->testRequest('http://127.0.0.1/api/rest');

        $lang = LangFactory::get();

        $this->assertInstanceOf(DeepLAdapter::class, $lang->getAdapter());
    }

    public function testLangFactoryResolvesGoogleTranslateAdapter(): void
    {
        config()->set('lang', [
            'default' => 'google_translate',
            'default_locale' => 'en',
            'file' => [],
            'deepl' => [
                'auth_key' => 'test-auth-key',
            ],
            'google_translate' => [
                'api_key' => 'test-api-key',
            ],
            'supported' => ['en', 'es'],
        ]);

        $this->testRequest('http://127.0.0.1/api/rest');

        $lang = LangFactory::get();

        $this->assertInstanceOf(GoogleTranslateAdapter::class, $lang->getAdapter());
    }

    #[DataProvider('langTokenRoutes')]
    public function testLangFactoryDetectsTheLanguageFromTheLangToken(string $pattern, string $prefix, string $uri, string $lang): void
    {
        $this->matchRoute($pattern, $uri, $prefix);

        $this->assertSame($lang, LangFactory::get()->getLang());
    }

    public static function langTokenRoutes(): array
    {
        return [
            'no prefix' => ['@lang?/posts', '', '/es/posts', 'es'],
            'module prefix' => ['@lang?/posts', 'blog', '/blog/es/posts', 'es'],
            'module prefix that is a language' => ['@lang?/posts', 'es', '/es/en/posts', 'en'],
            'module prefix of two segments' => ['@lang?/posts', 'admin/blog', '/admin/blog/es/posts', 'es'],
            'token after another segment' => ['archive/@lang/posts', '', '/archive/es/posts', 'es'],
            'token left out' => ['@lang?/posts', 'blog', '/blog/posts', 'en'],
        ];
    }

    public function testLangFactoryTakesTheQueryLanguageBeforeTheLangToken(): void
    {
        $this->matchRoute('@lang?/posts', '/es/posts?lang=en');

        $this->assertSame('en', LangFactory::get()->getLang());
    }

    public function testLangFactoryTakesTheLangTokenBeforeTheAcceptedLanguage(): void
    {
        $this->matchRoute('@lang?/posts', '/en/posts', '', ['Accept-Language' => 'es']);

        $this->assertSame('en', LangFactory::get()->getLang());
    }

    public function testLangFactoryIgnoresAUrlSegmentThatIsNotTheLangToken(): void
    {
        config()->set('lang.url_segment', 1);

        $this->matchRoute('[:alpha:2]?/posts', '/es/posts');

        $this->assertSame('en', LangFactory::get()->getLang());
    }

    public function testLangFactoryDetectedFromQueryParameter(): void
    {
        $this->testRequest('http://127.0.0.1/api/rest?lang=es');

        $lang = LangFactory::get();

        $this->assertEquals('es', $lang->getLang());
    }

    public function testLangFactoryDetectedFromAcceptedLangParameter(): void
    {
        $this->testRequest('http://127.0.0.1/api/rest', 'GET', [], ['Accept-Language' => 'es, en;q=0.8, fr;q=0.6']);

        $lang = LangFactory::get();

        $this->assertEquals('es', $lang->getLang());
    }

    public function testLangFactoryFallsBackToDefaultIfNoLangDetected(): void
    {
        $this->testRequest('http://127.0.0.1/api/rest');

        $lang = LangFactory::get();

        $this->assertEquals('en', $lang->getLang());
    }

    public function testLangFactoryFallsBackToDefaultIfProvidedLangIsNotSupported(): void
    {
        config()->set('lang', [
            'default' => 'file',
            'default_locale' => 'en',
            'file' => [],
            'supported' => ['en', 'es'],
        ]);

        $this->testRequest('http://127.0.0.1/fr/api/rest');

        $lang = LangFactory::get();

        $this->assertEquals('en', $lang->getLang());

        $this->resetLangFactory();

        $this->testRequest('http://127.0.0.1/api/rest?lang=fr');

        $lang = LangFactory::get();

        $this->assertEquals('en', $lang->getLang());

        $this->resetLangFactory();

        $this->testRequest('http://127.0.0.1/api/rest', 'GET', [], ['Accept-Language' => 'fr, en;q=0.8, fr;q=0.6']);

        $lang = LangFactory::get();

        $this->assertEquals('en', $lang->getLang());
    }

    public function testLangFactoryReturnsCachedInstanceWithoutDetectingLanguage(): void
    {
        $this->testRequest('http://127.0.0.1/api/rest?lang=es');

        $first = LangFactory::get();

        config()->set('lang.default_locale', null);

        $this->testRequest('http://127.0.0.1/api/rest');

        $this->assertSame($first, LangFactory::get());
    }

    public function testLangFactoryKeepsFirstLanguageWhenQueryParameterChanges(): void
    {
        $this->testRequest('http://127.0.0.1/api/rest?lang=es');

        $first = LangFactory::get();

        $this->testRequest('http://127.0.0.1/api/rest?lang=en');

        $second = LangFactory::get();

        $this->assertSame($first, $second);

        $this->assertEquals('es', $second->getLang());
    }

    public function testLangFactoryThrowsErrorIfNoDefaultLangFound(): void
    {
        config()->set('lang', [
            'default' => 'file',
            'default_locale' => null,
            'file' => [],
            'supported' => ['en', 'es'],
        ]);

        $this->testRequest('http://127.0.0.1/fr/api/rest');

        $this->expectException(LangException::class);

        $this->expectExceptionMessage('Misconfigured lang default config');

        LangFactory::get();
    }

    public function testLangFactoryThrowsErrorIfAdapterIsNotSupported(): void
    {
        config()->set('lang', [
            'default' => 'unknown',
            'default_locale' => 'en',
            'file' => [],
            'supported' => ['en', 'es'],
        ]);

        $this->expectException(LangException::class);
        $this->expectExceptionMessage('The adapter `unknown` is not supported.');

        LangFactory::get();
    }

    public function testLangFactoryThrowsErrorIfNoDefaultAdapterFound(): void
    {
        config()->set('lang', [
            'default' => null,
            'default_locale' => 'en',
            'file' => [],
            'supported' => ['en', 'es'],
        ]);

        $this->expectException(LangException::class);
        $this->expectExceptionMessage('Misconfigured lang default adapter config.');

        LangFactory::get();
    }

    public function testLangFactoryLoadConfigImportsTheLangConfig(): void
    {
        config()->flush();

        $this->assertFalse(config()->has('lang'));

        LangFactory::loadConfig();

        $this->assertSame(['en', 'es'], config()->get('lang.supported'));
    }

    public function testLangFactoryLoadConfigKeepsTheLoadedConfig(): void
    {
        config()->set('lang.supported', ['fr']);

        LangFactory::loadConfig();

        $this->assertSame(['fr'], config()->get('lang.supported'));
    }

    public function testLangFactoryLoadConfigDoesNotDetectTheLanguage(): void
    {
        LangFactory::loadConfig();

        $this->testRequest('http://127.0.0.1/api/rest?lang=es');

        $this->assertSame('es', LangFactory::get()->getLang());
    }

    /**
     * @param array<string, string> $headers
     */
    private function matchRoute(string $pattern, string $uri, string $prefix = '', array $headers = []): void
    {
        $routes = (new RouteBuilder(new RouteToken('@lang', ['en', 'es'])))->build(
            ['Test' => function ($route) use ($pattern): void {
                $route->get($pattern, 'PostController', 'posts');
            }],
            ['Test' => ['prefix' => $prefix]]
        );

        request()->create('GET', 'http://127.0.0.1' . $uri, [], $headers);

        $matchedRoute = (new RouteFinder($routes))->find(request());

        $this->assertNotNull($matchedRoute);

        request()->setMatchedRoute($matchedRoute);
    }

    private function resetLangFactory(): void
    {
        if (!Di::isRegistered(LangFactory::class)) {
            Di::register(LangFactory::class);
        }

        $factory = Di::get(LangFactory::class);
        $this->setPrivateProperty($factory, 'instances', []);
    }
}
