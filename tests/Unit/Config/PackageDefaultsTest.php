<?php

namespace Quantum\Tests\Unit\Config;

use Quantum\RateLimit\Factories\RateLimiterFactory;
use Quantum\Storage\Factories\FileSystemFactory;
use Quantum\Renderer\Factories\RendererFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Captcha\Factories\CaptchaFactory;
use Quantum\Session\Factories\SessionFactory;
use Quantum\Logger\Factories\LoggerFactory;
use Quantum\Mailer\Factories\MailerFactory;
use Quantum\Cache\Factories\CacheFactory;
use Quantum\Lang\Factories\LangFactory;
use Quantum\ResourceCache\ViewCache;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Http\Response;
use Quantum\Http\Request;
use Quantum\Cors\Cors;

class PackageDefaultsTest extends AppTestCase
{
    #[DataProvider('defaultProvider')]
    public function testThePackageShipsItsDefault(string $package, string $name): void
    {
        $defaultFile = dirname(__DIR__, 3) . DS . 'src' . DS . $package . DS . 'config' . DS . $name . '.php';

        $this->assertFileExists($defaultFile);
        $this->assertIsArray(require $defaultFile);

        // A default references nothing outside the framework
        $this->assertDoesNotMatchRegularExpression('/\b(Shared|Modules)\\\\/', (string) file_get_contents($defaultFile));
    }

    #[DataProvider('importProvider')]
    public function testThePackageUsesItsDefaultWithoutAnApplicationFile(string $name, callable $import): void
    {
        $sharedFile = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . $name . '.php';
        $hiddenFile = $sharedFile . '.hidden';

        rename($sharedFile, $hiddenFile);

        try {
            config()->delete($name);

            $import();

            $this->assertTrue(config()->has($name));
        } finally {
            rename($hiddenFile, $sharedFile);
        }
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function defaultProvider(): array
    {
        return [
            'cache' => ['Cache', 'cache'],
            'captcha' => ['Captcha', 'captcha'],
            'cors' => ['Cors', 'cors'],
            'fs' => ['Storage', 'fs'],
            'lang' => ['Lang', 'lang'],
            'logging' => ['Logger', 'logging'],
            'mailer' => ['Mailer', 'mailer'],
            'rate_limit' => ['RateLimit', 'rate_limit'],
            'session' => ['Session', 'session'],
            'view' => ['Renderer', 'view'],
            'view_cache' => ['ResourceCache', 'view_cache'],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: callable}>
     */
    public static function importProvider(): array
    {
        return [
            'cache' => ['cache', fn () => (new CacheFactory())->resolve()],
            'captcha' => ['captcha', fn () => (new CaptchaFactory())->resolve()],
            'cors' => ['cors', fn () => (new Cors())->apply(new Request(), new Response(), config())],
            'fs' => ['fs', fn () => (new FileSystemFactory())->resolve()],
            'lang' => ['lang', fn () => (new LangFactory())->resolve()],
            'logging' => ['logging', fn () => (new LoggerFactory())->resolve()],
            'mailer' => ['mailer', fn () => (new MailerFactory())->resolve()],
            'rate_limit' => ['rate_limit', fn () => (new RateLimiterFactory())->resolve()],
            'session' => ['session', fn () => (new SessionFactory())->resolve()],
            'view' => ['view', fn () => (new RendererFactory())->resolve()],
            'view_cache' => ['view_cache', fn () => (new ViewCache())->setup()],
        ];
    }
}
