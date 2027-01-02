<?php

namespace Quantum\Tests\Unit\Http\Helpers;

use Quantum\Session\Factories\SessionFactory;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\RouteCollection;
use Quantum\Router\RouteFinder;
use Quantum\Environment\Server;
use Quantum\Router\Route;
use Quantum\Http\Enums\ContentType;
use Quantum\Http\Enums\StatusCode;
use Quantum\Http\Response;
use Quantum\Http\Request;

class HttpHelperTestStringable
{
    public function __toString(): string
    {
        return '<script>alert(1)</script>';
    }
}

class HttpHelperTest extends AppTestCase
{
    public $session;
    private Request $request;
    private Response $response;

    public function setUp(): void
    {
        parent::setUp();

        $this->request = request();
        $this->response = response();
    }

    public function testRequestHelperReturnsDiInstance(): void
    {
        $this->assertInstanceOf(Request::class, request());
        $this->assertSame(request(), request());
    }

    public function testResponseHelperReturnsDiInstance(): void
    {
        $this->assertInstanceOf(Response::class, response());
        $this->assertSame(response(), response());
    }

    public function testPageNotFoundResponseIsJsonWhenAcceptListsJson(): void
    {
        request()->create('GET', '/no-such-page', [], ['Accept' => 'application/json, text/plain, */*']);

        $response = page_not_found_response();

        $this->assertSame(StatusCode::NOT_FOUND->value, $response->getStatusCode());
        $this->assertSame(ContentType::JSON->value, $response->getContentType());
        $this->assertStringContainsString('Page not found', $response->getContent());
    }

    public function testPageNotFoundResponseIsHtmlForBrowsers(): void
    {
        request()->create('GET', '/no-such-page', [], ['Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8']);

        $response = page_not_found_response();

        $this->assertSame(StatusCode::NOT_FOUND->value, $response->getStatusCode());
        $this->assertSame(ContentType::HTML->value, $response->getContentType());
    }

    public function testPageNotFoundResponseDecidesByTheGivenRequest(): void
    {
        request()->create('GET', '/no-such-page', [], ['Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8']);

        $request = new Request();
        $request->setHeader('Accept', 'application/json, text/plain, */*');

        $this->assertSame(ContentType::JSON->value, page_not_found_response($request)->getContentType());
    }

    public function testBaseUrlWithoutModulePrefix(): void
    {
        config()->set('app.base_url', null);

        $this->request->create('GET', 'https://example.com');

        $this->assertEquals('https://example.com', base_url());
    }

    public function testBaseUrlWithModulePrefix(): void
    {
        config()->set('app.base_url', null);

        $route = $this->compileRoute(new Route(
            ['GET'],
            '/signin',
            'AdminController',
            'signin'
        ));
        $route->module('admin')->prefix('admin');

        $routeCollection = new RouteCollection();

        $routeCollection->add($route);

        // Create route finder and find the route
        $router = new RouteFinder($routeCollection);

        $this->request->create('GET', 'https://testdomain.com/signin');

        $matchedRoute = $router->find($this->request);

        request()->setMatchedRoute($matchedRoute);

        $baseUrl = base_url(true);

        $this->assertEquals('https://testdomain.com/admin', $baseUrl);
    }

    public function testCurrentUrl(): void
    {
        $this->request->create('GET', 'http://test.com/post/12');

        $this->assertEquals('http://test.com/post/12', current_url());

        $this->request->create('GET', 'http://test.com/user/12?firstname=John&lastname=Doe');

        $this->assertEquals('http://test.com/user/12?firstname=John&lastname=Doe', current_url());

        $this->request->create('GET', 'http://test.com:8080/?firstname=John&lastname=Doe');

        $this->assertEquals('http://test.com:8080/?firstname=John&lastname=Doe', current_url());
    }

    public function testCurrentUrlOfRequestFromServer(): void
    {
        $this->assertEquals('http://test.com/', $this->requestFromServer('/', '')->getCurrentUrl());

        $this->assertEquals('http://test.com/en/posts', $this->requestFromServer('/en/posts', '')->getCurrentUrl());

        $this->assertEquals(
            'http://test.com/en/posts?q=php&page=3',
            $this->requestFromServer('/en/posts?q=php&page=3', 'q=php&page=3')->getCurrentUrl()
        );
    }

    private function requestFromServer(string $requestUri, string $queryString): Request
    {
        $server = new Server();
        $server->flush();
        $server->set('REQUEST_METHOD', 'GET');
        $server->set('REQUEST_URI', $requestUri);
        $server->set('QUERY_STRING', $queryString);
        $server->set('SERVER_NAME', 'test.com');
        $server->set('SERVER_PORT', 80);

        return new Request($server);
    }

    public function testRedirecting(): void
    {
        $this->assertFalse($this->response->hasHeader('Location'));

        $redirectResponse = redirect('/home');

        $this->assertSame($this->response, $redirectResponse);

        $this->assertTrue($this->response->hasHeader('Location'));

        $this->assertEquals('/home', $this->response->getHeader('Location'));
    }

    public function testRedirectHelpersTakeTheStatusAsACase(): void
    {
        $this->assertSame(301, redirect('/home', StatusCode::MOVED_PERMANENTLY)->getStatusCode());

        $this->assertSame(307, redirectWith('/home', [], StatusCode::TEMPORARY_REDIRECT)->getStatusCode());
    }

    public function testRedirectWithOldData(): void
    {
        $this->session = SessionFactory::get();

        $this->request->create('POST', '/', ['firstname' => 'Josh', 'lastname' => 'Doe']);

        $redirectResponse = redirectWith('/signup', $this->request->all());

        $this->assertSame($this->response, $redirectResponse);

        $this->assertTrue($this->response->hasHeader('Location'));

        $this->assertEquals('/signup', $this->response->getHeader('Location'));

        $this->assertEquals('Josh', old('firstname'));

        $this->assertEquals('Doe', old('lastname'));

        $this->session->flush();
    }

    public function testRedirectingBack(): void
    {
        $this->request->create('GET', 'http://example.com');

        $referrer = base_url() . '/page';

        server()->set('HTTP_REFERER', $referrer);

        $redirectResponse = back();

        $this->assertSame($this->response, $redirectResponse);

        $this->assertEquals($referrer, $this->response->getHeader('Location'));

        $this->assertEquals(StatusCode::FOUND->value, $this->response->getStatusCode());

        server()->flush();
    }

    public function testRedirectingBackFallsBackToBaseUrl(): void
    {
        back([], StatusCode::MOVED_PERMANENTLY);

        $this->assertEquals(base_url(), $this->response->getHeader('Location'));

        $this->assertEquals(StatusCode::MOVED_PERMANENTLY->value, $this->response->getStatusCode());
    }

    public function testRedirectingBackWithOldData(): void
    {
        $this->session = SessionFactory::get();

        back(['firstname' => 'Josh', 'lastname' => 'Doe']);

        $this->assertEquals('Josh', old('firstname'));

        $this->assertEquals('Doe', old('lastname'));

        $this->session->flush();
    }

    public function testOldEscapesTheValuesForHtml(): void
    {
        redirectWith('/signup', [
            'firstname' => '"><script>alert(1)</script>',
            'lastname' => "O'Hara & Doe",
            'tags' => ['<b>tea</b>', ['<i>cake</i>']],
            'age' => 30,
        ]);

        $this->assertSame('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', old('firstname'));
        $this->assertSame('O&#039;Hara &amp; Doe', old('lastname'));
        $this->assertSame(['&lt;b&gt;tea&lt;/b&gt;', ['&lt;i&gt;cake&lt;/i&gt;']], old('tags'));
        $this->assertSame(30, old('age'));
        $this->assertNull(old('email'));

        SessionFactory::get()->flush();
    }

    public function testOldEscapesStringableValuesForHtml(): void
    {
        $stringable = new HttpHelperTestStringable();

        redirectWith('/signup', ['name' => $stringable, 'tags' => [$stringable]]);

        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', old('name'));
        $this->assertSame(['&lt;script&gt;alert(1)&lt;/script&gt;'], old('tags'));

        SessionFactory::get()->flush();
    }
}
