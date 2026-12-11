<?php

namespace Quantum\Tests\Unit\Http\Traits\Request;

use Quantum\Tests\Unit\AppTestCase;

class HttpRequestUrlTest extends AppTestCase
{
    public function testSetGetProtocol(): void
    {
        $request = request();

        $request->create('GET', 'https://test.com');

        $this->assertEquals('https', $request->getProtocol());

        $request->setProtocol('http');

        $this->assertEquals('http', $request->getProtocol());
    }

    public function testSetGetHost(): void
    {
        $request = request();

        $request->create('GET', 'https://test.com/dashboard');

        $this->assertEquals('test.com', $request->getHost());

        $request->setHost('tester.com');

        $this->assertEquals('tester.com', $request->getHost());
    }

    public function testSetGetPort(): void
    {
        $request = request();

        $request->create('GET', 'https://test.com:8080/dashboard');

        $this->assertEquals('8080', $request->getPort());

        $request->setPort('9000');

        $this->assertEquals('9000', $request->getPort());
    }

    public function testSetGetUri(): void
    {
        $request = request();

        $request->create('GET', 'http://test.com/post/12');

        $this->assertEquals('/post/12', $request->getUri());

        $request->setUri('post/edit/12');

        $this->assertEquals('/post/edit/12', $request->getUri());
    }

    public function testCreateSetsTheUriAsARealRequest(): void
    {
        $request = request();

        $request->create('GET', 'http://test.com/en/posts?q=php');

        $this->assertEquals('/en/posts?q=php', $request->getUri());

        $request->create('GET', 'http://test.com');

        $this->assertEquals('/', $request->getUri());

        $request->create('GET', 'post/12');

        $this->assertEquals('/post/12', $request->getUri());
    }

    public function testSetUriSetsTheUriAsARealRequest(): void
    {
        $request = request();

        $request->setUri('en/posts');

        $this->assertEquals('/en/posts', $request->getUri());

        $request->setUri('/en/posts?q=php');

        $this->assertEquals('/en/posts?q=php', $request->getUri());

        $request->setUri('');

        $this->assertEquals('/', $request->getUri());
    }

    public function testGetSegments(): void
    {
        $request = request();

        $request->create('GET', 'post/12/notes');

        $this->assertIsArray($request->getAllSegments());

        $this->assertEquals('post', $request->getSegment(1));

        $this->assertEquals('12', $request->getSegment(2));

        $this->assertNull($request->getSegment(10));
    }
}
