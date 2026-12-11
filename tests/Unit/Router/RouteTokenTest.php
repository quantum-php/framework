<?php

namespace Quantum\Tests\Unit\Router;

use Quantum\Router\Exceptions\RouteException;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\RouteToken;

class RouteTokenTest extends AppTestCase
{
    public function testRouteTokenKeepsNameAndSupportedValues(): void
    {
        $token = new RouteToken('@lang', [2 => 'en', 5 => 'es']);

        $this->assertSame('@lang', $token->getName());
        $this->assertSame(['en', 'es'], $token->getSupported());
    }

    public function testRouteTokenAllowsANameOf25Letters(): void
    {
        $name = '@' . str_repeat('a', 25);

        $this->assertSame($name, (new RouteToken($name, ['en']))->getName());
    }

    public function testRouteTokenAllowsAnEmptySupportedList(): void
    {
        $this->assertSame([], (new RouteToken('@lang', []))->getSupported());
    }

    #[DataProvider('invalidNameProvider')]
    public function testRouteTokenNameMustBeAtSignAndLetters(string $name): void
    {
        $this->expectException(RouteException::class);
        $this->expectExceptionMessage('Route token name `' . $name . '` must be `@` followed by 1 to 25 letters');

        new RouteToken($name, ['en']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNameProvider(): array
    {
        return [
            'no at sign' => ['lang'],
            'dash' => ['@foo-bar'],
            'only at sign' => ['@'],
            'digit' => ['@v1'],
            'empty' => [''],
            'final newline' => ["@lang\n"],
            'longer than 25 letters' => ['@' . str_repeat('a', 26)],
        ];
    }

    /**
     * @param array<mixed> $supported
     */
    #[DataProvider('invalidSupportedProvider')]
    public function testRouteTokenSupportedValuesMustBeSegmentStrings(array $supported): void
    {
        $this->expectException(RouteException::class);
        $this->expectExceptionMessage('Route token `@lang` supported values must be non-empty strings without `/`');

        new RouteToken('@lang', $supported);
    }

    /**
     * @return array<string, array{array<mixed>}>
     */
    public static function invalidSupportedProvider(): array
    {
        return [
            'slash' => [['en/us']],
            'empty string' => [['en', '']],
            'integer' => [[1, 2]],
            'null' => [[null]],
        ];
    }
}
