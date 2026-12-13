<?php

namespace Quantum\Tests\Unit\Router;

use Quantum\Router\Exceptions\RouteException;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\Route;
use InvalidArgumentException;

class RouteTest extends AppTestCase
{
    public function testRouteControllerRouteConstruction(): void
    {
        $route = new Route(
            ['get', 'post'],
            'users',
            'UserController',
            'listAction'
        );

        $this->assertSame(['GET', 'POST'], $route->getMethods());

        $this->assertSame('users', $route->getPattern());

        $this->assertSame('UserController', $route->getController());

        $this->assertSame('listAction', $route->getAction());

        $this->assertFalse($route->isClosure());
    }

    public function testRouteClosureRouteConstruction(): void
    {
        $handler = function (): void {
        };

        $route = new Route(
            ['GET'],
            'health',
            null,
            null,
            $handler
        );

        $this->assertTrue($route->isClosure());

        $this->assertSame($handler, $route->getClosure());

        $this->assertNull($route->getController());

        $this->assertNull($route->getAction());
    }

    public function testRouteConstructorRejectsEmptyMethods(): void
    {
        $this->expectException(RouteException::class);

        new Route([], 'users', 'UserController', 'listAction');
    }

    public function testRouteClosureRouteCannotDefineControllerOrAction(): void
    {
        $this->expectException(RouteException::class);

        new Route(
            ['GET'],
            'health',
            'HealthController',
            'checkAction',
            function (): void {
            }
        );
    }

    public function testRouteControllerRouteRequiresControllerAndAction(): void
    {
        $this->expectException(RouteException::class);

        new Route(['GET'], 'users', null, null);
    }

    public function testRouteAllowsMethodIsCaseInsensitive(): void
    {
        $route = new Route(
            ['GET'],
            'users',
            'UserController',
            'listAction'
        );

        $this->assertTrue($route->allowsMethod('get'));

        $this->assertTrue($route->allowsMethod('GET'));

        $this->assertFalse($route->allowsMethod('POST'));
    }

    public function testRouteCacheConfigurationIsStored(): void
    {
        $route = new Route(
            ['GET'],
            'reports',
            'ReportController',
            'indexAction'
        );

        $route->cache(true, 120);

        $this->assertSame(
            ['enabled' => true, 'ttl' => 120],
            $route->getCache()
        );
    }

    public function testRouteCsrfSettingIsStored(): void
    {
        $route = new Route(['POST'], 'reports', 'ReportController', 'storeAction');

        $this->assertNull($route->getCsrf());

        $route->csrf(false);

        $this->assertFalse($route->getCsrf());

        $route->csrf();

        $this->assertTrue($route->getCsrf());

        $this->assertTrue($route->toArray()['csrf']);
    }

    public function testRouteCompiledPatternCanBeStored(): void
    {
        $route = new Route(
            ['GET'],
            'users',
            'UserController',
            'listAction'
        );

        $route->setCompiled('^users$', []);

        $this->assertSame('^users$', $route->getCompiledPattern());
    }

    public function testRouteRateLimitConfigurationIsStored(): void
    {
        $route = new Route(
            ['GET'],
            'posts',
            'PostController',
            'indexAction'
        );

        $route->rateLimit(100, 60);

        $this->assertSame(
            ['limit' => 100, 'interval' => 60],
            $route->getRateLimit()
        );
    }

    public function testRouteMiddlewareStackingOrder(): void
    {
        $route = new Route(
            ['GET'],
            'users',
            'UserController',
            'listAction'
        );

        $route->addMiddlewares(['auth', 'log']);
        $route->addMiddlewares(['csrf', 'throttle']);

        $this->assertSame(
            ['csrf', 'throttle', 'auth', 'log'],
            $route->getMiddlewares()
        );
    }

    public function testRouteToArrayExportsRouteState(): void
    {
        $route = new Route(
            ['GET'],
            'users',
            'UserController',
            'listAction'
        );

        $route->cache(true, 60);

        $data = $route->toArray();

        $this->assertIsArray($data);

        $this->assertSame(['GET'], $data['methods']);

        $this->assertSame('users', $data['route']);

        $this->assertSame('UserController', $data['controller']);

        $this->assertSame('listAction', $data['action']);

        $this->assertSame(['enabled' => true, 'ttl' => 60], $data['cache']);

        $this->assertNull($data['rateLimit']);
    }

    public function testRouteToArrayIncludesRateLimit(): void
    {
        $route = new Route(
            ['GET'],
            'posts',
            'PostController',
            'indexAction'
        );

        $route->rateLimit(50, 30);

        $data = $route->toArray();

        $this->assertSame(['limit' => 50, 'interval' => 30], $data['rateLimit']);
    }

    public function testRouteRateLimitRejectsNonPositiveLimit(): void
    {
        $route = new Route(
            ['GET'],
            'posts',
            'PostController',
            'indexAction'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid parameter $limit: must be greater than 0.');

        $route->rateLimit(0, 60);
    }

    public function testRouteRateLimitRejectsNonPositiveInterval(): void
    {
        $route = new Route(
            ['GET'],
            'posts',
            'PostController',
            'indexAction'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid parameter $interval: must be greater than 0.');

        $route->rateLimit(100, 0);
    }

    public function testRouteParamNamesAreStoredWithCompiledPattern(): void
    {
        $route = new Route(
            ['GET'],
            'users/[id=:num]',
            'UserController',
            'showAction'
        );

        $this->assertNull($route->getCompiledPattern());
        $this->assertSame([], $route->getParamNames());

        $route->setCompiled('(\/)?users(\/)(?<id>[0-9]+)', ['id']);

        $this->assertSame('(\/)?users(\/)(?<id>[0-9]+)', $route->getCompiledPattern());
        $this->assertSame(['id'], $route->getParamNames());
    }
}
