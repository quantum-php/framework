<?php

namespace Quantum\Tests\Unit\Cookie;

use Quantum\Tests\Unit\AppTestCase;
use __PHP_Incomplete_Class;
use Quantum\Cookie\Cookie;
use stdClass;

class CookieTest extends AppTestCase
{
    private Cookie $cookie;

    private array $storage = [];

    public function setUp(): void
    {
        parent::setUp();

        $this->cookie = new Cookie($this->storage);
    }

    public function tearDown(): void
    {
        $this->cookie->flush();
        parent::tearDown();
    }

    public function testCookieConstructor(): void
    {
        $this->assertInstanceOf(Cookie::class, $this->cookie);
    }

    public function testCookieAll(): void
    {
        $this->assertEmpty($this->cookie->all());

        $this->cookie->set('test', 'Test data');

        $this->cookie->set('user', ['username' => 'test@unit.com']);

        $this->assertNotEmpty($this->cookie->all());

        $this->assertIsArray($this->cookie->all());

        $this->assertArrayHasKey('test', $this->cookie->all());
    }

    public function testCookieGetSetHasDelete(): void
    {
        $this->assertNull($this->cookie->get('auth'));

        $this->assertFalse($this->cookie->has('auth'));

        $this->cookie->set('auth', 'Authenticated');

        $this->assertTrue($this->cookie->has('auth'));

        $this->assertEquals('Authenticated', $this->cookie->get('auth'));

        $this->cookie->delete('auth');

        $this->assertFalse($this->cookie->has('auth'));

        $this->assertNull($this->cookie->get('auth'));
    }

    public function testCookieGetReturnsAnUnencryptedSerializedObjectAsText(): void
    {
        $serializedObject = 'O:8:"stdClass":1:{s:1:"a";s:1:"b";}';

        $storage = ['remember_token' => $serializedObject];

        $cookie = new Cookie($storage);

        $this->assertSame($serializedObject, $cookie->get('remember_token'));

        $this->assertSame($serializedObject, $cookie->all()['remember_token']);
    }

    public function testCookieGetDoesNotBuildObjectsFromEncryptedValues(): void
    {
        $objectValue = new stdClass();
        $objectValue->key = 'value';

        $this->cookie->set('remember_token', $objectValue);

        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $this->cookie->get('remember_token'));

        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $this->cookie->all()['remember_token']);
    }

    public function testCookieGetReturnsEncryptedArrays(): void
    {
        $this->cookie->set('user', ['username' => 'test@unit.com']);

        $this->assertSame(['username' => 'test@unit.com'], $this->cookie->get('user'));
    }

    public function testCookieGetDoesNotDecryptAnUnsignedValue(): void
    {
        $unsignedValue = crypto_encode('admin');

        $storage = ['role' => $unsignedValue];

        $cookie = new Cookie($storage);

        $this->assertSame($unsignedValue, $cookie->get('role'));

        $this->assertSame($unsignedValue, $cookie->all()['role']);
    }

    public function testCookieGetDoesNotDecryptAChangedValue(): void
    {
        $this->cookie->set('role', 'user');

        $signedValue = $this->storage['role'];

        $changedValue = ($signedValue[0] === 'A' ? 'B' : 'A') . substr($signedValue, 1);

        $storage = ['role' => $changedValue];

        $cookie = new Cookie($storage);

        $this->assertSame($changedValue, $cookie->get('role'));
    }

    public function testCookieGetReturnsAPlainCookieAsText(): void
    {
        $storage = ['consent' => 'consent-given'];

        $cookie = new Cookie($storage);

        $this->assertSame('consent-given', $cookie->get('consent'));
    }

    public function testCookieFlush(): void
    {
        $this->cookie->set('test', 'Test data');

        $this->assertNotEmpty($this->cookie->all());

        $this->cookie->flush();

        $this->assertEmpty($this->cookie->all());
    }

}
