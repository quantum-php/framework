<?php

namespace Quantum\Tests\Unit\Cors;

use Quantum\Cors\Exceptions\CorsException;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Config\Config;
use Quantum\Http\Response;
use Quantum\Http\Request;
use Quantum\Cors\Cors;

class CorsTest extends AppTestCase
{
    public function testCorsRejectsAHeaderNameAsKey(): void
    {
        $this->expectException(CorsException::class);
        $this->expectExceptionMessage('The CORS option `Access-Control-Allow-Origin` is not supported');

        $this->apply([
            'Access-Control-Allow-Origin' => '*',
        ], $this->request('GET'));
    }

    public function testCorsRejectsAnUnsupportedOptionNextToSupportedOnes(): void
    {
        $this->expectException(CorsException::class);
        $this->expectExceptionMessage('The CORS option `allowed_origin` is not supported');

        $this->apply([
            'allowed_methods' => ['GET'],
            'allowed_origin' => ['*'],
        ], $this->request('GET'));
    }

    public function testCorsReflectsAnAllowedOrigin(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test', 'https://b.test'],
        ], $this->request('GET', 'https://b.test'));

        $this->assertSame('https://b.test', $response->getHeader('Access-Control-Allow-Origin'));
        $this->assertSame('Origin', $response->getHeader('Vary'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Credentials'));
    }

    public function testCorsSendsOnlyVaryForAnotherOrigin(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
        ], $this->request('GET', 'https://evil.test'));

        $this->assertSame(['Vary' => 'Origin'], $response->allHeaders());
    }

    public function testCorsSendsOnlyVaryWithoutAnOriginForAnOriginList(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
        ], $this->request('GET'));

        $this->assertSame(['Vary' => 'Origin'], $response->allHeaders());
    }

    public function testCorsSendsAWildcardOriginWithoutAnOrigin(): void
    {
        // With '*' the answer must not depend on the Origin, or a cache could serve it to a cross-origin request
        $response = $this->apply([
            'allowed_origins' => ['*'],
            'exposed_headers' => ['X-Total'],
        ], $this->request('GET'));

        $this->assertSame([
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Expose-Headers' => 'X-Total',
        ], $response->allHeaders());
    }

    public function testCorsSendsAWildcardOriginWithoutCredentials(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['*'],
        ], $this->request('GET', 'https://a.test'));

        $this->assertSame('*', $response->getHeader('Access-Control-Allow-Origin'));
        $this->assertFalse($response->hasHeader('Vary'));
    }

    public function testCorsSendsNoCredentialsForAnyOrigin(): void
    {
        // Credentials for every website would let any of them read the user's data, so they are never sent with '*'
        $response = $this->apply([
            'allowed_origins' => ['*'],
            'allowed_methods' => ['*'],
            'supports_credentials' => true,
        ], $this->preflight('https://evil.test', 'PUT', 'Content-Type'));

        $this->assertSame('*', $response->getHeader('Access-Control-Allow-Origin'));
        $this->assertSame('*', $response->getHeader('Access-Control-Allow-Methods'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Credentials'));
        $this->assertFalse($response->hasHeader('Vary'));
    }

    public function testCorsSendsCredentialsWithAListedOrigin(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
            'supports_credentials' => true,
        ], $this->request('GET', 'https://a.test'));

        $this->assertSame('https://a.test', $response->getHeader('Access-Control-Allow-Origin'));
        $this->assertSame('true', $response->getHeader('Access-Control-Allow-Credentials'));
        $this->assertSame('Origin', $response->getHeader('Vary'));
    }

    public function testCorsAnswersAPreflightWithMethodsHeadersAndMaxAge(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
            'allowed_methods' => ['GET', 'POST'],
            'allowed_headers' => ['Content-Type', 'Authorization'],
            'exposed_headers' => ['X-Total'],
            'max_age' => 600,
        ], $this->preflight('https://a.test', 'POST', 'Content-Type'));

        $this->assertSame('https://a.test', $response->getHeader('Access-Control-Allow-Origin'));
        $this->assertSame('GET, POST', $response->getHeader('Access-Control-Allow-Methods'));
        $this->assertSame('Content-Type, Authorization', $response->getHeader('Access-Control-Allow-Headers'));
        $this->assertSame('600', $response->getHeader('Access-Control-Max-Age'));
        $this->assertFalse($response->hasHeader('Access-Control-Expose-Headers'));
        $this->assertSame('Origin', $response->getHeader('Vary'));
    }

    public function testCorsSendsNoWildcardExposedHeaderWithCredentials(): void
    {
        // Browsers read '*' as a header named '*' when credentials are sent
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
            'exposed_headers' => ['*', 'X-Total'],
            'supports_credentials' => true,
        ], $this->request('GET', 'https://a.test'));

        $this->assertSame('X-Total', $response->getHeader('Access-Control-Expose-Headers'));
    }

    public function testCorsSendsNoExposedHeadersForOnlyAWildcardWithCredentials(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
            'exposed_headers' => ['*'],
            'supports_credentials' => true,
        ], $this->request('GET', 'https://a.test'));

        $this->assertFalse($response->hasHeader('Access-Control-Expose-Headers'));
    }

    public function testCorsSendsPreflightHeadersOnlyToAPreflight(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
            'allowed_methods' => ['GET'],
            'allowed_headers' => ['Content-Type'],
            'exposed_headers' => ['X-Total', 'X-Page'],
            'max_age' => 600,
        ], $this->request('GET', 'https://a.test'));

        $this->assertSame('X-Total, X-Page', $response->getHeader('Access-Control-Expose-Headers'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Methods'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Headers'));
        $this->assertFalse($response->hasHeader('Access-Control-Max-Age'));
    }

    public function testCorsSendsWildcardMethodsWithoutCredentials(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['*'],
            'allowed_methods' => ['*'],
        ], $this->preflight('https://a.test', 'PUT', 'X-Custom'));

        $this->assertSame('*', $response->getHeader('Access-Control-Allow-Methods'));
        $this->assertFalse($response->hasHeader('Access-Control-Max-Age'));
    }

    public function testCorsReflectsTheRequestedHeadersForWildcardHeaders(): void
    {
        // '*' in Access-Control-Allow-Headers never covers Authorization, so the requested headers are sent back
        $response = $this->apply([
            'allowed_origins' => ['*'],
            'allowed_headers' => ['*'],
        ], $this->preflight('https://a.test', 'GET', 'Authorization, Content-Type'));

        $this->assertSame('Authorization, Content-Type', $response->getHeader('Access-Control-Allow-Headers'));
        $this->assertSame('Access-Control-Request-Headers', $response->getHeader('Vary'));
    }

    public function testCorsReflectsTheRequestedMethodAndHeadersForWildcardsWithCredentials(): void
    {
        $response = $this->apply([
            'allowed_origins' => ['https://a.test'],
            'allowed_methods' => ['*'],
            'allowed_headers' => ['*'],
            'supports_credentials' => true,
        ], $this->preflight('https://a.test', 'PUT', 'X-Custom, Content-Type'));

        $this->assertSame('PUT', $response->getHeader('Access-Control-Allow-Methods'));
        $this->assertSame('X-Custom, Content-Type', $response->getHeader('Access-Control-Allow-Headers'));
        $this->assertSame('Origin, Access-Control-Request-Method, Access-Control-Request-Headers', $response->getHeader('Vary'));
    }

    public function testCorsKeepsAnExistingVaryHeader(): void
    {
        $response = new Response();
        $response->setHeader('Vary', 'Accept-Encoding');

        $this->apply([
            'allowed_origins' => ['https://a.test'],
        ], $this->request('GET', 'https://a.test'), $response);

        $this->assertSame('Accept-Encoding, Origin', $response->getHeader('Vary'));
    }

    public function testCorsLoadsTheConfigWhenItIsMissing(): void
    {
        $config = new Config();
        $response = new Response();

        (new Cors())->apply($this->request('GET', 'https://a.test'), $response, $config);

        $this->assertTrue($config->has('cors'));
        $this->assertSame('*', $response->getHeader('Access-Control-Allow-Origin'));
    }

    /**
     * @param array<string, mixed> $cors
     */
    private function apply(array $cors, Request $request, ?Response $response = null): Response
    {
        $config = new Config();
        $config->set('cors', $cors);

        $response ??= new Response();

        (new Cors())->apply($request, $response, $config);

        return $response;
    }

    private function request(string $method, ?string $origin = null): Request
    {
        $request = new Request();
        $request->create($method, '/api/posts');

        if ($origin !== null) {
            $request->setHeader('Origin', $origin);
        }

        return $request;
    }

    private function preflight(string $origin, string $method, string $headers): Request
    {
        $request = $this->request('OPTIONS', $origin);
        $request->setHeader('Access-Control-Request-Method', $method);
        $request->setHeader('Access-Control-Request-Headers', $headers);

        return $request;
    }
}
