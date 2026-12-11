<?php

namespace Quantum\Tests\Unit\Router;

use Quantum\Router\Exceptions\RouteException;
use Quantum\Router\PatternCompiler;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\RouteToken;
use Quantum\Router\Route;

class PatternCompilerTest extends AppTestCase
{
    protected PatternCompiler $compiler;
    private Route $route;

    public function setUp(): void
    {
        parent::setUp();
        $this->compiler = new PatternCompiler();
    }

    public function testPatternCompilerStaticRouteMatch(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'users', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/users'));

        $this->assertSame([], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/users/'));

        $this->assertFalse($this->compiler->match($this->route, '/users/1'));
    }

    public function testPatternCompilerNumericParamMatch(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/users/42'));

        $this->assertSame(['id' => '42'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/users/abc'));

        $this->assertSame([], $this->compiler->getParams());
    }

    public function testPatternCompilerAlphaParamMatch(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'tag/[name=:alpha]', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/tag/test'));

        $this->assertSame(['name' => 'test'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/tag/test1'));
    }

    public function testPatternCompilerAnyParamMatch(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'file/[path=:any]', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/file/a-b_c'));

        $this->assertSame(['path' => 'a-b_c'], $this->compiler->getParams());
    }

    public function testPatternCompilerOptionalParamAtEnd(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'post/[id=:num]?', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/post'));

        $this->assertSame(['id' => null], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/post/7'));

        $this->assertSame(['id' => '7'], $this->compiler->getParams());
    }

    public function testPatternCompilerLengthConstraint(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'code/[id=:num:4]', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/code/1234'));

        $this->assertSame(['id' => '1234'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/code/123'));
    }

    public function testPatternCompilerCompileReturnsPatternAndParamNames(): void
    {
        $this->route = new Route(['GET'], 'user/[id=:num]/post/[:any]?', 'Ctrl', 'act');

        [$pattern, $paramNames] = $this->compiler->compile($this->route);

        $this->assertSame('(\/)?user(\/)(?<id>[0-9]+)(\/)post(\/)?(?<_segment3>[^\/]*)', $pattern);
        $this->assertSame(['id', '_segment3'], $paramNames);
    }

    public function testPatternCompilerMatchUsesStoredCompiledPatternAndParamNames(): void
    {
        $this->route = new Route(['GET'], 'users', 'Ctrl', 'act');

        [$pattern, $paramNames] = $this->compiler->compile(new Route(['GET'], 'posts/[id=:num]', 'Ctrl', 'act'));

        $this->route->setCompiled($pattern, $paramNames);

        $this->assertTrue($this->compiler->match($this->route, '/posts/7'));

        $this->assertSame(['id' => '7'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/users'));
    }

    public function testPatternCompilerMatchThrowsForRouteNotCompiled(): void
    {
        $this->route = new Route(['GET'], 'users', 'Ctrl', 'act');

        $this->expectException(RouteException::class);
        $this->expectExceptionMessage('Route `users` is not compiled');

        $this->compiler->match($this->route, '/users');
    }

    public function testPatternCompilerMultipleParams(): void
    {
        $this->route = $this->compileRoute(new Route(
            ['GET'],
            'user/[id=:num]/post/[slug=:alpha]',
            'Ctrl',
            'act'
        ));

        $this->assertTrue($this->compiler->match($this->route, '/user/5/post/hello'));

        $this->assertSame(['id' => '5', 'slug' => 'hello'], $this->compiler->getParams());
    }

    public function testPatternCompilerOptionalLeadingParam(): void
    {
        $this->route = $this->compileRoute(new Route(
            ['GET'],
            '[:alpha:2]?/about',
            'Ctrl',
            'act'
        ));

        $this->assertTrue($this->compiler->match($this->route, '/about'));

        $this->assertTrue($this->compiler->match($this->route, '/en/about'));
    }

    public function testPatternCompilerInvalidParamNameThrowsException(): void
    {
        $this->route = new Route(['GET'], '[id1=:num]', 'Ctrl', 'act');

        $this->expectException(RouteException::class);

        $this->compiler->compile($this->route);
    }

    public function testPatternCompilerDuplicateParamNameThrowsException(): void
    {
        $this->route = new Route(
            ['GET'],
            '[id=:num]/[id=:num]',
            'Ctrl',
            'act'
        );

        $this->expectException(RouteException::class);

        $this->compiler->compile($this->route);
    }

    public function testPatternCompilerUrlDecodedInput(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'user/[id=:num]', 'Ctrl', 'act'));

        $this->assertTrue(
            $this->compiler->match(
                $this->route,
                '/user/%34%32'
            )
        );

        $this->assertSame(['id' => '42'], $this->compiler->getParams());
    }

    public function testPatternCompilerIgnoresQueryStringOfRequestUri(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/users/%34%32?page=2'));

        $this->assertSame(['id' => '42'], $this->compiler->getParams());
    }

    public function testPatternCompilerRootPatternMatches(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '/', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/'));
    }

    public function testPatternCompilerParamsResetAfterFailedMatch(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act'));

        $this->compiler->match($this->route, '/users/42');
        $this->assertSame(['id' => '42'], $this->compiler->getParams());

        $this->compiler->match($this->route, '/users/abc');
        $this->assertSame([], $this->compiler->getParams());
    }

    public function testPatternCompilerTokenMatchesOnlyItsValues(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang/posts', 'Ctrl', 'act'), new RouteToken('@lang', ['en', 'es']));

        $this->assertTrue($this->compiler->match($this->route, '/en/posts'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertSame([], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/es/posts'));
        $this->assertSame(['lang' => 'es'], $this->compiler->getTokens());

        $this->assertFalse($this->compiler->match($this->route, '/fr/posts'));
        $this->assertFalse($this->compiler->match($this->route, '/posts'));
        $this->assertFalse($this->compiler->match($this->route, '/enposts'));
        $this->assertFalse($this->compiler->match($this->route, '/@lang/posts'));
    }

    public function testPatternCompilerTokenStaysOutOfParams(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang/post/[uuid=:any]', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/en/post/abc'));
        $this->assertSame(['uuid' => 'abc'], $this->compiler->getParams());
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
    }

    public function testPatternCompilerTokenAsLastSegment(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'posts/@lang', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/posts/en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/posts'));
        $this->assertFalse($this->compiler->match($this->route, '/postsen'));

        $this->route = $this->compileRoute(new Route(['GET'], '@lang', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/en'));
        $this->assertFalse($this->compiler->match($this->route, '/'));
    }

    public function testPatternCompilerSeveralTokensInOnePattern(): void
    {
        $this->route = $this->compileRoute(
            new Route(['GET'], '@version/@lang/posts', 'Ctrl', 'act'),
            new RouteToken('@lang', ['en']),
            new RouteToken('@version', ['v1', 'v2'])
        );

        $this->assertTrue($this->compiler->match($this->route, '/v2/en/posts'));
        $this->assertSame(['version' => 'v2', 'lang' => 'en'], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/en/v2/posts'));
    }

    public function testPatternCompilerTokenValueIsMatchedLiterally(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@version/posts', 'Ctrl', 'act'), new RouteToken('@version', ['v1.0']));

        $this->assertTrue($this->compiler->match($this->route, '/v1.0/posts'));
        $this->assertFalse($this->compiler->match($this->route, '/v1x0/posts'));
    }

    public function testPatternCompilerAtSegmentWithoutValuesStaysText(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang/posts', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, '/@lang/posts'));
        $this->assertSame([], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/en/posts'));

        $this->route = $this->compileRoute(new Route(['GET'], '@john/posts', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/@john/posts'));
        $this->assertSame([], $this->compiler->getTokens());
    }

    public function testPatternCompilerDuplicateTokenThrowsException(): void
    {
        $compiler = new PatternCompiler(new RouteToken('@lang', ['en']));

        $this->expectException(RouteException::class);
        $this->expectExceptionMessage('Route param name `@lang` already in use');

        $compiler->compile(new Route(['GET'], '@lang/@lang', 'Ctrl', 'act'));
    }

    public function testPatternCompilerSameTokenGivenTwiceThrowsException(): void
    {
        $this->expectException(RouteException::class);
        $this->expectExceptionMessage('Route param name `@lang` already in use');

        new PatternCompiler(new RouteToken('@lang', ['en']), new RouteToken('@lang', ['es']));
    }

    public function testPatternCompilerOptionalTokenMatchesWithAndWithoutItsValue(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang?/posts', 'Ctrl', 'act'), new RouteToken('@lang', ['en', 'es']));

        $this->assertTrue($this->compiler->match($this->route, '/posts'));
        $this->assertSame(['lang' => null], $this->compiler->getTokens());
        $this->assertSame([], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/en/posts'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->assertTrue($this->compiler->match($this->route, '/posts/'));

        $this->assertFalse($this->compiler->match($this->route, '/enposts'));
        $this->assertFalse($this->compiler->match($this->route, '/fr/posts'));
        $this->assertFalse($this->compiler->match($this->route, '//posts'));
    }

    public function testPatternCompilerOptionalTokenStaysOutOfParams(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang?/post/[uuid=:any]', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/post/abc'));
        $this->assertSame(['uuid' => 'abc'], $this->compiler->getParams());
        $this->assertSame(['lang' => null], $this->compiler->getTokens());

        $this->assertTrue($this->compiler->match($this->route, '/en/post/abc'));
        $this->assertSame(['uuid' => 'abc'], $this->compiler->getParams());
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
    }

    public function testPatternCompilerOptionalTokenAsLastSegment(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'posts/@lang?', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/posts'));
        $this->assertSame(['lang' => null], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/posts/'));
        $this->assertTrue($this->compiler->match($this->route, '/posts/en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->assertFalse($this->compiler->match($this->route, '/postsen'));
        $this->assertFalse($this->compiler->match($this->route, '/posts/fr'));

        $this->route = $this->compileRoute(new Route(['GET'], '@lang?', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/'));
        $this->assertSame(['lang' => null], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/fr'));
    }

    public function testPatternCompilerOptionalTokenBetweenSegments(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'blog/@lang?/posts', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/blog/posts'));
        $this->assertSame(['lang' => null], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/blog/en/posts'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/blog/enposts'));
    }

    public function testPatternCompilerOptionalTokenBeforeLastParam(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang?/[id=:num]', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/en/7'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertSame(['id' => '7'], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/7'));
        $this->assertSame(['lang' => null], $this->compiler->getTokens());
        $this->assertSame(['id' => '7'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/en//7'));
        $this->assertFalse($this->compiler->match($this->route, '/en7'));
        $this->assertFalse($this->compiler->match($this->route, '/en'));
    }

    public function testPatternCompilerOptionalTokenBeforeOptionalLastParam(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang?/[id=:num]?', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/en/7'));
        $this->assertSame(['id' => '7'], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertSame(['id' => null], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/7'));
        $this->assertTrue($this->compiler->match($this->route, '/'));
        $this->assertFalse($this->compiler->match($this->route, '/en7'));
    }

    public function testPatternCompilerOptionalTokenBeforeLastToken(): void
    {
        $tokens = [new RouteToken('@lang', ['en']), new RouteToken('@version', ['v1'])];

        $this->route = $this->compileRoute(new Route(['GET'], '@lang?/@version', 'Ctrl', 'act'), ...$tokens);

        $this->assertTrue($this->compiler->match($this->route, '/en/v1'));
        $this->assertSame(['lang' => 'en', 'version' => 'v1'], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/v1'));
        $this->assertFalse($this->compiler->match($this->route, '/en//v1'));
        $this->assertFalse($this->compiler->match($this->route, '/env1'));

        $this->route = $this->compileRoute(new Route(['GET'], '@lang?/@version?', 'Ctrl', 'act'), ...$tokens);

        $this->assertTrue($this->compiler->match($this->route, '/en/v1'));
        $this->assertTrue($this->compiler->match($this->route, '/en'));
        $this->assertSame(['lang' => 'en', 'version' => null], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/'));
        $this->assertFalse($this->compiler->match($this->route, '/env1'));
    }

    public function testPatternCompilerOptionalTokenAfterTextBeforeLastParam(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], 'blog/@lang?/[id=:num]', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/blog/en/7'));
        $this->assertTrue($this->compiler->match($this->route, '/blog/7'));
        $this->assertSame(['lang' => null], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/blog//7'));
        $this->assertFalse($this->compiler->match($this->route, '/blog/en7'));
    }

    public function testPatternCompilerTwoOptionalTokensBeforeLastParam(): void
    {
        $this->route = $this->compileRoute(
            new Route(['GET'], '@version?/@lang?/[id=:num]', 'Ctrl', 'act'),
            new RouteToken('@lang', ['en']),
            new RouteToken('@version', ['v1'])
        );

        $this->assertTrue($this->compiler->match($this->route, '/v1/en/7'));
        $this->assertSame(['version' => 'v1', 'lang' => 'en'], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/en/7'));
        $this->assertTrue($this->compiler->match($this->route, '/v1/7'));
        $this->assertTrue($this->compiler->match($this->route, '/7'));
        $this->assertFalse($this->compiler->match($this->route, '/v1en/7'));
    }

    public function testPatternCompilerOptionalParamBeforeOptionalToken(): void
    {
        $tokens = [new RouteToken('@lang', ['en']), new RouteToken('@version', ['v1'])];

        $this->route = $this->compileRoute(new Route(['GET'], '[slug=:alpha]?/@lang?/[id=:num]', 'Ctrl', 'act'), ...$tokens);

        $this->assertTrue($this->compiler->match($this->route, '/abc/7'));
        $this->assertTrue($this->compiler->match($this->route, '/abc/en/7'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertSame(['slug' => 'abc', 'id' => '7'], $this->compiler->getParams());
        $this->assertTrue($this->compiler->match($this->route, '/7'));
        $this->assertFalse($this->compiler->match($this->route, '/abc7'));
        $this->assertFalse($this->compiler->match($this->route, '/abc//7'));

        $this->route = $this->compileRoute(new Route(['GET'], '[slug=:alpha]?/@lang?/@version', 'Ctrl', 'act'), ...$tokens);

        $this->assertTrue($this->compiler->match($this->route, '/abc/v1'));
        $this->assertTrue($this->compiler->match($this->route, '/abc/en/v1'));
        $this->assertFalse($this->compiler->match($this->route, '/abcv1'));

        $this->route = $this->compileRoute(new Route(['GET'], '[slug=:alpha:3]?/@lang?/[id=:num]?', 'Ctrl', 'act'), ...$tokens);

        $this->assertTrue($this->compiler->match($this->route, '/abc/en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/abcen'));
    }

    public function testPatternCompilerLeadingOptionalTokensWithoutLeadingSlash(): void
    {
        $this->route = $this->compileRoute(
            new Route(['GET'], '@lang?/@version?/blog', 'Ctrl', 'act'),
            new RouteToken('@lang', ['en']),
            new RouteToken('@version', ['v1'])
        );

        $this->assertTrue($this->compiler->match($this->route, 'v1/blog'));
        $this->assertSame(['lang' => null, 'version' => 'v1'], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, 'en/v1/blog'));
        $this->assertTrue($this->compiler->match($this->route, '/v1/blog'));
        $this->assertFalse($this->compiler->match($this->route, 'env1/blog'));
        $this->assertFalse($this->compiler->match($this->route, '/env1/blog'));
    }

    public function testPatternCompilerTextThenOnlyOptionalSegments(): void
    {
        $tokens = [new RouteToken('@lang', ['en']), new RouteToken('@version', ['v1'])];

        $this->route = $this->compileRoute(new Route(['GET'], 'blog/@lang?/[id=:num]?', 'Ctrl', 'act'), ...$tokens);

        $this->assertTrue($this->compiler->match($this->route, '/blog'));
        $this->assertSame(['lang' => null], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/blog/en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertTrue($this->compiler->match($this->route, '/blog/7'));
        $this->assertTrue($this->compiler->match($this->route, '/blog/en/7'));
        $this->assertFalse($this->compiler->match($this->route, '/blogen'));
        $this->assertFalse($this->compiler->match($this->route, '/blog/en7'));
        $this->assertFalse($this->compiler->match($this->route, '/blog//7'));

        $this->route = $this->compileRoute(new Route(['GET'], 'blog/@lang?/@version?', 'Ctrl', 'act'), ...$tokens);

        $this->assertTrue($this->compiler->match($this->route, '/blog'));
        $this->assertTrue($this->compiler->match($this->route, '/blog/en'));
        $this->assertTrue($this->compiler->match($this->route, '/blog/v1'));
        $this->assertTrue($this->compiler->match($this->route, '/blog/en/v1'));
        $this->assertSame(['lang' => 'en', 'version' => 'v1'], $this->compiler->getTokens());
        $this->assertFalse($this->compiler->match($this->route, '/blogen'));
        $this->assertFalse($this->compiler->match($this->route, '/blog/env1'));
    }

    public function testPatternCompilerRequiredTokenValueIsAWholeSegment(): void
    {
        $lang = new RouteToken('@lang', ['en']);

        $this->route = $this->compileRoute(new Route(['GET'], '@lang/[id=:num]?', 'Ctrl', 'act'), $lang);

        $this->assertTrue($this->compiler->match($this->route, '/en'));
        $this->assertTrue($this->compiler->match($this->route, '/en/7'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
        $this->assertSame(['id' => '7'], $this->compiler->getParams());
        $this->assertFalse($this->compiler->match($this->route, '/en7'));

        $this->route = $this->compileRoute(new Route(['GET'], '[slug=:alpha]?/@lang/posts', 'Ctrl', 'act'), $lang);

        $this->assertTrue($this->compiler->match($this->route, '/abc/en/posts'));
        $this->assertTrue($this->compiler->match($this->route, '/en/posts'));
        $this->assertFalse($this->compiler->match($this->route, '/abcen/posts'));

        $this->route = $this->compileRoute(new Route(['GET'], '[slug=:alpha]?/@lang', 'Ctrl', 'act'), $lang);

        $this->assertTrue($this->compiler->match($this->route, '/abc/en'));
        $this->assertFalse($this->compiler->match($this->route, '/abcen'));
    }

    public function testPatternCompilerMatchesTheLongestTokenName(): void
    {
        $name = str_repeat('a', 25);

        $this->route = $this->compileRoute(new Route(['GET'], '@' . $name . '/posts', 'Ctrl', 'act'), new RouteToken('@' . $name, ['en']));

        $this->assertTrue($this->compiler->match($this->route, '/en/posts'));
        $this->assertSame([$name => 'en'], $this->compiler->getTokens());
    }

    public function testPatternCompilerDoesNotReadALeadingDoubleSlashAsAHost(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '[:alpha:2]?', 'Ctrl', 'act'));

        $this->assertFalse($this->compiler->match($this->route, '//'));
        $this->assertFalse($this->compiler->match($this->route, '//en'));
        $this->assertFalse($this->compiler->match($this->route, '//en?page=2'));
        $this->assertTrue($this->compiler->match($this->route, '/en?page=2'));
        $this->assertTrue($this->compiler->match($this->route, '/'));

        $this->route = $this->compileRoute(new Route(['GET'], '@lang?', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->assertFalse($this->compiler->match($this->route, '//'));
        $this->assertFalse($this->compiler->match($this->route, '//en'));
        $this->assertTrue($this->compiler->match($this->route, '/en'));

        $this->route = $this->compileRoute(new Route(['GET'], '[id=:num]', 'Ctrl', 'act'));

        $this->assertFalse($this->compiler->match($this->route, '//en/7'));
        $this->assertTrue($this->compiler->match($this->route, '/7'));
    }

    public function testPatternCompilerDoesNotMatchAnUnparsablePathAsEmpty(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '[:alpha:2]?', 'Ctrl', 'act'));

        $this->assertFalse($this->compiler->match($this->route, '/en:80'));
    }

    public function testPatternCompilerMatchesTheRequestPathOfAFullUrl(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '[:alpha:2]', 'Ctrl', 'act'));

        $this->assertTrue($this->compiler->match($this->route, 'http://localhost/en?page=2'));
        $this->assertSame(['_segment0' => 'en'], $this->compiler->getParams());
    }

    public function testPatternCompilerTokensResetAfterFailedMatch(): void
    {
        $this->route = $this->compileRoute(new Route(['GET'], '@lang/posts', 'Ctrl', 'act'), new RouteToken('@lang', ['en']));

        $this->compiler->match($this->route, '/en/posts');
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->compiler->match($this->route, '/fr/posts');
        $this->assertSame([], $this->compiler->getTokens());
    }
}
