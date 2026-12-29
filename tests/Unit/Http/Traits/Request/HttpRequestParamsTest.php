<?php

namespace Quantum\Tests\Unit\Http\Traits\Request;

use Quantum\Tests\Unit\AppTestCase;
use Quantum\Http\Enums\ContentType;
use Quantum\Http\Request;

class RawInputStreamStub
{
    public static string $body = '';

    /** @var resource|null */
    public $context;

    private int $position = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->position = 0;

        return $path === 'php://input';
    }

    public function stream_read(int $count): string
    {
        $chunk = substr(self::$body, $this->position, $count);

        $this->position += strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->position >= strlen(self::$body);
    }

    public function stream_stat(): array
    {
        return [];
    }
}

class HttpRequestParamsTest extends AppTestCase
{
    public function testUrlEncodedBodyKeepsEncodedAmpersandInValue(): void
    {
        $request = $this->requestWithUrlEncodedBody('POST', 'title=Tom+%26+Jerry');

        $this->assertSame(['title' => 'Tom & Jerry'], $request->all());
    }

    public function testUrlEncodedBodyKeepsEncodedAmpersandBeforeNextParam(): void
    {
        $request = $this->requestWithUrlEncodedBody('PUT', 'table=a%26b&data=x');

        $this->assertSame(['table' => 'a&b', 'data' => 'x'], $request->all());
    }

    public function testUrlEncodedBodyKeepsEncodedPlusInValue(): void
    {
        $request = $this->requestWithUrlEncodedBody('PATCH', 'q=1%2B1');

        $this->assertSame(['q' => '1+1'], $request->all());
    }

    public function testUrlEncodedBodyWithPlainValues(): void
    {
        $request = $this->requestWithUrlEncodedBody('POST', 'title=Hello&id=5');

        $this->assertSame(['title' => 'Hello', 'id' => '5'], $request->all());
    }

    private function requestWithUrlEncodedBody(string $method, string $body): Request
    {
        server()->set('REQUEST_METHOD', $method);
        server()->set('CONTENT_TYPE', ContentType::URL_ENCODED->value);

        RawInputStreamStub::$body = $body;

        stream_wrapper_unregister('php');
        stream_wrapper_register('php', RawInputStreamStub::class);

        try {
            return new Request(server());
        } finally {
            stream_wrapper_restore('php');
        }
    }
}
