<?php

namespace Quantum\Tests\Unit\Router;

use Quantum\Router\Exceptions\RouteException;
use Quantum\Router\PatternCompiler;
use Quantum\Tests\Unit\AppTestCase;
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
        $this->route = new Route(['GET'], 'users', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/users'));

        $this->assertSame([], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/users/'));

        $this->assertFalse($this->compiler->match($this->route, '/users/1'));
    }

    public function testPatternCompilerNumericParamMatch(): void
    {
        $this->route = new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/users/42'));

        $this->assertSame(['id' => '42'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/users/abc'));

        $this->assertSame([], $this->compiler->getParams());
    }

    public function testPatternCompilerAlphaParamMatch(): void
    {
        $this->route = new Route(['GET'], 'tag/[name=:alpha]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/tag/test'));

        $this->assertSame(['name' => 'test'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/tag/test1'));
    }

    public function testPatternCompilerAnyParamMatch(): void
    {
        $this->route = new Route(['GET'], 'file/[path=:any]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/file/a-b_c'));

        $this->assertSame(['path' => 'a-b_c'], $this->compiler->getParams());
    }

    public function testPatternCompilerOptionalParamAtEnd(): void
    {
        $this->route = new Route(['GET'], 'post/[id=:num]?', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/post'));

        $this->assertSame(['id' => null], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/post/7'));

        $this->assertSame(['id' => '7'], $this->compiler->getParams());
    }

    public function testPatternCompilerLengthConstraint(): void
    {
        $this->route = new Route(['GET'], 'code/[id=:num:4]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/code/1234'));

        $this->assertSame(['id' => '1234'], $this->compiler->getParams());

        $this->assertFalse($this->compiler->match($this->route, '/code/123'));
    }

    public function testPatternCompilerMultipleParams(): void
    {
        $this->route = new Route(
            ['GET'],
            'user/[id=:num]/post/[slug=:alpha]',
            'Ctrl',
            'act'
        );

        $this->assertTrue($this->compiler->match($this->route, '/user/5/post/hello'));

        $this->assertSame(['id' => '5', 'slug' => 'hello'], $this->compiler->getParams());
    }

    public function testPatternCompilerOptionalLeadingParam(): void
    {
        $this->route = new Route(
            ['GET'],
            '[:alpha:2]?/about',
            'Ctrl',
            'act'
        );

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

    public function tesPatternCompilertUrlDecodedInput(): void
    {
        $this->route = new Route(['GET'], 'user/[id=:num]', 'Ctrl', 'act');

        $this->assertTrue(
            $this->compiler->match(
                $this->route,
                '/user/%34%32'
            )
        );

        $this->assertSame(['id' => '42'], $this->compiler->getParams());
    }

    public function testPatternCompilerRootPatternMatches(): void
    {
        $this->route = new Route(['GET'], '/', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/'));
    }

    public function testPatternCompilerParamsResetAfterFailedMatch(): void
    {
        $this->route = new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act');

        $this->compiler->match($this->route, '/users/42');
        $this->assertSame(['id' => '42'], $this->compiler->getParams());

        $this->compiler->match($this->route, '/users/abc');
        $this->assertSame([], $this->compiler->getParams());
    }

    public function testPatternCompilerLangTokenMatchesLanguageOfAnyLength(): void
    {
        $this->route = new Route(['GET'], '@lang/faq', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/en/faq'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->assertTrue($this->compiler->match($this->route, '/eng/faq'));
        $this->assertSame(['lang' => 'eng'], $this->compiler->getTokens());
    }

    public function testPatternCompilerLangTokenIsRequired(): void
    {
        $this->route = new Route(['GET'], '@lang/faq', 'Ctrl', 'act');

        $this->assertFalse($this->compiler->match($this->route, '/faq'));
        $this->assertSame([], $this->compiler->getTokens());

        $this->assertFalse($this->compiler->match($this->route, '/e1/faq'));
    }

    public function testPatternCompilerLangTokenIsKeptOutOfParams(): void
    {
        $this->route = new Route(['GET'], '@lang/post/[uuid=:any]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/es/post/abc-1'));

        $this->assertSame(['uuid' => 'abc-1'], $this->compiler->getParams());
        $this->assertSame(['lang' => 'es'], $this->compiler->getTokens());
    }

    public function testPatternCompilerLangTokenInTheMiddleOfThePattern(): void
    {
        $this->route = new Route(['GET'], 'api/v1/@lang/posts', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/api/v1/en/posts'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->assertFalse($this->compiler->match($this->route, '/api/v1/posts'));
    }

    public function testPatternCompilerLangTokenAsTheLastSegment(): void
    {
        $this->route = new Route(['GET'], '@lang', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->assertFalse($this->compiler->match($this->route, '/'));
    }

    public function testPatternCompilerParamNamedLangNextToLangToken(): void
    {
        $this->route = new Route(['GET'], '@lang/docs/[lang=:alpha]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/en/docs/php'));

        $this->assertSame(['lang' => 'php'], $this->compiler->getParams());
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());
    }

    public function testPatternCompilerUnknownAtSegmentStaysPlainText(): void
    {
        $this->route = new Route(['GET'], '@john/posts', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/@john/posts'));
        $this->assertSame([], $this->compiler->getParams());
        $this->assertSame([], $this->compiler->getTokens());

        $this->assertFalse($this->compiler->match($this->route, '/en/posts'));
    }

    public function testPatternCompilerUnknownAtSegmentAsTheLastSegment(): void
    {
        $this->route = new Route(['GET'], '@me', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/@me'));
        $this->assertSame([], $this->compiler->getTokens());
    }

    public function testPatternCompilerOptionalLangIsNotAToken(): void
    {
        $this->route = new Route(['GET'], '@lang?/posts', 'Ctrl', 'act');

        $this->assertFalse($this->compiler->match($this->route, '/en/posts'));
        $this->assertSame([], $this->compiler->getTokens());
    }

    public function testPatternCompilerRepeatedTokenThrowsException(): void
    {
        $this->route = new Route(['GET'], '@lang/posts/@lang', 'Ctrl', 'act');

        $this->expectException(RouteException::class);
        $this->expectExceptionMessage('Route param name `@lang` already in use');

        $this->compiler->compile($this->route);
    }

    public function testPatternCompilerTokensResetAfterFailedMatch(): void
    {
        $this->route = new Route(['GET'], '@lang/posts', 'Ctrl', 'act');

        $this->compiler->match($this->route, '/en/posts');
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->compiler->match($this->route, '/en/users');
        $this->assertSame([], $this->compiler->getTokens());
    }

    public function testPatternCompilerParamDoesNotRunIntoAnOptionalLastParam(): void
    {
        $this->route = new Route(['GET'], '[name=:alpha]/[id=:num]?', 'Ctrl', 'act');

        $this->assertFalse($this->compiler->match($this->route, '/en42'));

        $this->assertTrue($this->compiler->match($this->route, '/en/42'));
        $this->assertSame(['name' => 'en', 'id' => '42'], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/en'));
        $this->assertSame(['name' => 'en', 'id' => null], $this->compiler->getParams());
    }

    public function testPatternCompilerTokenDoesNotRunIntoAnOptionalLastParam(): void
    {
        $this->route = new Route(['GET'], '@lang/[id=:num]?', 'Ctrl', 'act');

        $this->assertFalse($this->compiler->match($this->route, '/en42'));

        $this->assertTrue($this->compiler->match($this->route, '/en/42'));
        $this->assertSame(['id' => '42'], $this->compiler->getParams());
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->assertTrue($this->compiler->match($this->route, '/eng'));
        $this->assertSame(['lang' => 'eng'], $this->compiler->getTokens());
    }

    public function testPatternCompilerOptionalLeadingParamDoesNotRunIntoTheNextSegment(): void
    {
        $this->route = new Route(['GET'], '[:alpha:2]?/about', 'Ctrl', 'act');

        $this->assertFalse($this->compiler->match($this->route, '/enabout'));

        $this->assertTrue($this->compiler->match($this->route, '/about'));
        $this->assertTrue($this->compiler->match($this->route, '/en/about'));
    }

    public function testPatternCompilerEmptyOptionalParamBetweenSegments(): void
    {
        $this->route = new Route(['GET'], 'test/[:alpha:2]?/Test/[id=:any]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, 'test/Test/5'));
        $this->assertSame(['_segment1' => null, 'id' => '5'], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, 'test/en/Test/5'));
        $this->assertSame(['_segment1' => 'en', 'id' => '5'], $this->compiler->getParams());
    }

    public function testPatternCompilerEmptyOptionalLeadingParamWithoutLeadingSlash(): void
    {
        $this->route = new Route(['GET'], '[:alpha:2]?/about', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, 'about'));
        $this->assertTrue($this->compiler->match($this->route, 'en/about'));
        $this->assertFalse($this->compiler->match($this->route, 'enabout'));
    }

    public function testPatternCompilerSingleRequiredParamMatchesUriWithoutLeadingSlash(): void
    {
        $this->route = new Route(['GET'], '[id=:num]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '42'));
        $this->assertSame(['id' => '42'], $this->compiler->getParams());

        $this->assertTrue($this->compiler->match($this->route, '/42'));
    }

    public function testPatternCompilerSingleTokenMatchesUriWithoutLeadingSlash(): void
    {
        $this->route = new Route(['GET'], '@lang', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, 'en'));
        $this->assertSame(['lang' => 'en'], $this->compiler->getTokens());

        $this->assertFalse($this->compiler->match($this->route, ''));
    }

    public function testPatternCompilerTokenAfterLiteralStillNeedsTheSlash(): void
    {
        $this->route = new Route(['GET'], 'home/@lang', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, 'home/en'));
        $this->assertFalse($this->compiler->match($this->route, 'homeen'));
    }

    public function testPatternCompilerRouteWithoutTokensHasNoTokens(): void
    {
        $this->route = new Route(['GET'], 'users/[id=:num]', 'Ctrl', 'act');

        $this->assertTrue($this->compiler->match($this->route, '/users/42'));
        $this->assertSame([], $this->compiler->getTokens());
    }
}
