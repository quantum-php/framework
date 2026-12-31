<?php

namespace Quantum\Tests\_root\modules\Test\Middlewares {
    use Quantum\Middleware\Middleware;
    use Quantum\Http\Request;
    use Quantum\Http\Response;
    use Closure;

    class TestMwOne extends Middleware
    {
        public static array $calls = [];

        public function apply(Request $request, Closure $next): Response
        {
            self::$calls[] = 'TestMwOne';
            return $next($request);
        }
    }

    class TestMwTwo extends Middleware
    {
        public function apply(Request $request, Closure $next): Response
        {
            TestMwOne::$calls[] = 'TestMwTwo';
            $response = response();
            $response->setHeader('X-Test', 'Passed');
            return $next($request);
        }
    }

    class TestMwBlocker extends Middleware
    {
        public function apply(Request $request, Closure $next): Response
        {
            TestMwOne::$calls[] = 'TestMwBlocker';
            $response = response();
            return $response->json(['status' => 'blocked']);
        }
    }

    class InvalidMw
    {
        public function apply(Request $request, Closure $next)
        {
            return $next($request);
        }
    }
}

namespace Quantum\Tests\_root\modules\Test\Middlewares\V1 {
    use Quantum\Tests\_root\modules\Test\Middlewares\TestMwOne;

    class Auth extends TestMwOne
    {
    }
}

namespace Quantum\Tests\_root\modules\Test\Middlewares\Admin {
    use Quantum\Tests\_root\modules\Test\Middlewares\TestMwTwo;

    class Audit extends TestMwTwo
    {
    }
}

namespace Quantum\Tests\Unit\Middleware {

    use Quantum\Tests\Unit\AppTestCase;
    use Quantum\Middleware\MiddlewareManager;
    use Quantum\Middleware\Exceptions\MiddlewareException;
    use Quantum\Router\MatchedRoute;
    use Quantum\Router\Route;
    use Quantum\Http\Request;
    use Quantum\Http\Response;
    use Mockery;
    use Quantum\Tests\_root\modules\Test\Middlewares\TestMwOne;

    class MiddlewareManagerTest extends AppTestCase
    {
        public function tearDown(): void
        {
            Mockery::close();
            parent::tearDown();
        }

        public function testMiddlewareManagerExecutesSequentially(): void
        {
            TestMwOne::$calls = [];

            $route = new Route(['GET'], '/test-route', 'TestController', 'index');
            $route->addMiddlewares(['TestMwOne', 'TestMwTwo']);
            $route->module('Test');

            $matchedRoute = new MatchedRoute($route, []);

            $request = request();
            $manager = new MiddlewareManager($matchedRoute);
            $result = $manager->applyMiddlewares($request, fn (Request $request): Response => response()->json(['status' => 'terminal']));

            $this->assertSame(response(), $result);
            $this->assertEquals(['TestMwOne', 'TestMwTwo'], TestMwOne::$calls);
            $this->assertEquals('Passed', $result->getHeader('X-Test'));
            $this->assertEquals('{"status":"terminal"}', $result->getContent());
        }

        public function testMiddlewareManagerResolvesNestedMiddlewareInTheRouteModule(): void
        {
            TestMwOne::$calls = [];

            $route = new Route(['GET'], '/test-route', 'TestController', 'index');
            $route->module('Test');
            $route->addMiddlewares(['V1\Auth', 'Admin\Audit', 'TestMwBlocker']);

            $manager = new MiddlewareManager(new MatchedRoute($route, []));
            $manager->applyMiddlewares(request(), fn (Request $request): Response => response());

            $this->assertSame(['TestMwOne', 'TestMwTwo', 'TestMwBlocker'], TestMwOne::$calls);
        }

        public function testMiddlewareManagerCanShortCircuit(): void
        {
            TestMwOne::$calls = [];

            $route = new Route(['GET'], '/test-route', 'TestController', 'index');
            $route->addMiddlewares(['TestMwOne', 'TestMwBlocker', 'TestMwTwo']);
            $route->module('Test');

            $matchedRoute = new MatchedRoute($route, []);

            $request = request();
            $manager = new MiddlewareManager($matchedRoute);
            $result = $manager->applyMiddlewares($request, fn (Request $request): Response => response()->json(['status' => 'terminal']));

            $this->assertSame(response(), $result);
            $this->assertEquals(['TestMwOne', 'TestMwBlocker'], TestMwOne::$calls);
            $this->assertEquals('{"status":"blocked"}', $result->getContent());
            $this->assertNull($result->getHeader('X-Test'));
        }

        public function testMiddlewareManagerThrowsWhenMiddlewareDoesNotExist(): void
        {
            $this->expectException(MiddlewareException::class);

            $route = new Route(['GET'], '/test-route', 'TestController', 'index');
            $route->addMiddlewares(['NonExistentMw']);
            $route->module('Test');

            $matchedRoute = new MatchedRoute($route, []);

            $manager = new MiddlewareManager($matchedRoute);
            $manager->applyMiddlewares(request(), fn (Request $request): Response => response()->json([]));
        }

        public function testMiddlewareManagerThrowsWhenNotInstanceOfMiddleware(): void
        {
            $this->expectException(MiddlewareException::class);

            $route = new Route(['GET'], '/test-route', 'TestController', 'index');
            $route->addMiddlewares(['InvalidMw']);
            $route->module('Test');

            $matchedRoute = new MatchedRoute($route, []);

            $manager = new MiddlewareManager($matchedRoute);
            $manager->applyMiddlewares(request(), fn (Request $request): Response => response()->json([]));
        }

        public function testMiddlewareManagerPrependsFrameworkRateLimitMiddleware(): void
        {
            $route = new Route(['GET'], '/test-route', 'TestController', 'index');
            $route->module('Test');
            $route->rateLimit(100, 60);

            $matchedRoute = new MatchedRoute($route, []);

            $manager = new MiddlewareManager($matchedRoute);
            $result = $manager->applyMiddlewares(
                request(),
                fn (Request $request): Response => response()->json(['status' => 'terminal'])
            );

            $this->assertSame(response(), $result);
            $this->assertSame('100', $result->getHeader('X-RateLimit-Limit'));
            $this->assertSame('{"status":"terminal"}', $result->getContent());
        }

    }
}
