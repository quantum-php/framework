<?php

namespace Quantum\Tests\Unit\Router;

use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\RouteCollection;
use Quantum\Router\MatchedRoute;
use Quantum\Router\RouteFinder;
use Quantum\Router\RouteToken;
use Quantum\Router\Route;

class RouteFinderTest extends AppTestCase
{
    private RouteCollection $collection;
    private RouteFinder $finder;

    public function setUp(): void
    {
        parent::setUp();

        $this->collection = new RouteCollection();
        $this->finder = new RouteFinder($this->collection);
    }

    public function testRouteFinderFindReturnsMatchedRouteForStaticMatch(): void
    {
        $route = $this->compileRoute(new Route(['GET'], 'users', 'Ctrl', 'act'));
        $this->collection->add($route);

        $req = request();
        $req->create('GET', '/users');

        $result = $this->finder->find($req);

        $this->assertInstanceOf(MatchedRoute::class, $result);
        $this->assertSame($route, $result->getRoute());
        $this->assertSame([], $result->getParams());
    }

    public function testRouteFinderFindReturnsNullWhenNoMatch(): void
    {
        $route = $this->compileRoute(new Route(['GET'], 'users', 'Ctrl', 'act'));
        $this->collection->add($route);

        $req = request();
        $req->create('GET', '/posts');

        $this->assertNull($this->finder->find($req));
    }

    public function testRouteFinderFindSkipsWrongHttpMethod(): void
    {
        $route = $this->compileRoute(new Route(['POST'], 'users', 'Ctrl', 'act'));
        $this->collection->add($route);

        $req = request();
        $req->create('GET', '/users');

        $this->assertNull($this->finder->find($req));
    }

    public function testRouteFinderFindReturnsFirstMatchingRouteOnly(): void
    {
        $r1 = $this->compileRoute(new Route(['GET'], 'users', 'C1', 'a1'));
        $r2 = $this->compileRoute(new Route(['GET'], 'users', 'C2', 'a2'));

        $this->collection->add($r1);
        $this->collection->add($r2);

        $req = request();
        $req->create('GET', '/users');

        $result = $this->finder->find($req);

        $this->assertSame($r1, $result->getRoute());
    }

    public function testRouteFinderFindPassesExtractedParams(): void
    {
        $route = $this->compileRoute(new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act'));
        $this->collection->add($route);

        $req = request();
        $req->create('GET', '/users/42');

        $result = $this->finder->find($req);

        $this->assertSame(['id' => '42'], $result->getParams());
    }

    public function testRouteFinderFindWithMultipleRoutesOnlyOneMatches(): void
    {
        $r1 = $this->compileRoute(new Route(['GET'], 'posts', 'Ctrl', 'act'));
        $this->collection->add($r1);

        $r2 = $this->compileRoute(new Route(['GET'], 'users', 'C', 'a'));
        $this->collection->add($r2);

        $req = request();
        $req->create('GET', '/users');

        $result = $this->finder->find($req);

        $this->assertSame($r2, $result->getRoute());
    }

    public function testRouteFinderFindDecodesUri(): void
    {
        $this->collection->add($this->compileRoute(new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act')));

        $req = request();
        $req->create('GET', '/users/%34%32?page=2');

        $this->assertSame(['id' => '42'], $this->finder->find($req)->getParams());
    }

    public function testRouteFinderFindAcceptsTrailingSlash(): void
    {
        $route = $this->compileRoute(new Route(['GET'], 'posts', 'Ctrl', 'act'));
        $this->collection->add($route);

        $req = request();
        $req->create('GET', '/posts/');

        $this->assertSame($route, $this->finder->find($req)->getRoute());
    }

    public function testRouteFinderFindGivesNullForOptionalParamsWithoutValue(): void
    {
        $this->collection->add($this->compileRoute(new Route(['GET'], '[:alpha:2]?/verify/[code=:any]?', 'Ctrl', 'act')));

        $req = request();
        $req->create('GET', '/verify');

        $this->assertSame(['_segment0' => null, 'code' => null], $this->finder->find($req)->getParams());

        $req->create('GET', '/en/verify/xyz');

        $this->assertSame(['_segment0' => 'en', 'code' => 'xyz'], $this->finder->find($req)->getParams());
    }

    public function testRouteFinderFindMatchesOptionalParamInTheMiddle(): void
    {
        $this->collection->add($this->compileRoute(new Route(['GET'], 'a/[x=:num]?/b', 'Ctrl', 'act')));

        $req = request();
        $req->create('GET', '/a/b');

        $this->assertSame(['x' => null], $this->finder->find($req)->getParams());

        $req->create('GET', '/a/1/b');

        $this->assertSame(['x' => '1'], $this->finder->find($req)->getParams());
    }

    public function testRouteFinderFindSkipsRoutesThatDoNotMatchBeforeTheMatch(): void
    {
        $this->collection->add($this->compileRoute(new Route(['GET'], '[:alpha:2]?/about', 'C1', 'a1')));
        $post = $this->compileRoute(new Route(['GET'], '[:alpha:2]?/post/[uuid=:any]', 'C2', 'a2'));
        $this->collection->add($post);

        $req = request();
        $req->create('GET', '/en/post/abc-123');

        $result = $this->finder->find($req);

        $this->assertSame($post, $result->getRoute());
        $this->assertSame(['_segment0' => 'en', 'uuid' => 'abc-123'], $result->getParams());
    }

    public function testRouteFinderFindPassesTokensApartFromParams(): void
    {
        $this->collection->add($this->compileRoute(new Route(['GET'], '@lang?/post/[uuid=:any]', 'Ctrl', 'act'), new RouteToken('@lang', ['en'])));

        $req = request();
        $req->create('GET', '/en/post/abc');

        $result = $this->finder->find($req);

        $this->assertSame(['uuid' => 'abc'], $result->getParams());
        $this->assertSame(['lang' => 'en'], $result->getTokens());

        $req->create('GET', '/post/abc');

        $result = $this->finder->find($req);

        $this->assertSame(['uuid' => 'abc'], $result->getParams());
        $this->assertSame(['lang' => null], $result->getTokens());
    }
}
