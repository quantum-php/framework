<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Quantum\Tests\Unit\AppTestCase;
use Quantum\Module\ModuleManager;
use Quantum\Router\MatchedRoute;
use Quantum\Router\Route;

/**
 * The Web templates have no prefix, so only one of them can be in the module config at a time:
 * the single-author tests come first, then the multi-author ones, so each template is generated once.
 * The modules have their own names: Windows may keep a removed module folder of another test until the run ends.
 */
class DemoViewsEscapingTest extends AppTestCase
{
    /**
     * The module generated from each template
     */
    private const MODULES = [
        'DemoWebSingle' => 'EscapingSingle',
        'DemoWebMulti' => 'EscapingMulti',
    ];

    /**
     * The module generated last, kept while the tests use the same template
     */
    private static ?string $generated = null;

    public static function tearDownAfterClass(): void
    {
        self::removeModule();
    }

    public function testSingleAuthorPostCardShowsTheTitleAndTextEscapedOnce(): void
    {
        $this->assertPostCardShowsTheTitleAndTextEscapedOnce('DemoWebSingle');
    }

    public function testSingleAuthorMyPostsShowsTheTitleEscapedOnce(): void
    {
        $this->assertMyPostsShowsTheTitleEscapedOnce('DemoWebSingle');
    }

    public function testSingleAuthorPostCardTextIsCut(): void
    {
        $this->assertPostCardTextIsCut('DemoWebSingle');
    }

    public function testMultiAuthorPostCardShowsTheTitleAndTextEscapedOnce(): void
    {
        $this->assertPostCardShowsTheTitleAndTextEscapedOnce('DemoWebMulti');
    }

    public function testMultiAuthorMyPostsShowsTheTitleEscapedOnce(): void
    {
        $this->assertMyPostsShowsTheTitleEscapedOnce('DemoWebMulti');
    }

    public function testMultiAuthorPostCardTextIsCut(): void
    {
        $this->assertPostCardTextIsCut('DemoWebMulti');
    }

    public function testMultiAuthorSinglePostShowsItsCommentsEscapedOnce(): void
    {
        $this->generateModule('DemoWebMulti');

        // the params PostController::post() gives the single post page
        $html = view()->renderPartial('post/single', [
            'post' => raw_param($this->transformPost('DemoWebMulti', 'Tea', 'Tea')),
            'comments' => [[
                'content' => "Don't stop",
                'date' => '2026/12/17 10:00',
                'author' => ['firstname' => "O'Hara", 'lastname' => 'Doe', 'image' => 'user-1/avatar.jpg'],
            ]],
            'referer' => null,
        ]);

        $this->assertStringContainsString('Don&#039;t stop', $html);
        $this->assertStringContainsString('alt="O&#039;Hara"', $html);
        $this->assertStringContainsString('<strong>O&#039;Hara Doe</strong>', $html);
        $this->assertStringNotContainsString('&amp;', $html);
    }

    private function assertPostCardShowsTheTitleAndTextEscapedOnce(string $template): void
    {
        $this->generateModule($template);

        $html = view()->renderPartial('post/post', [
            'posts' => [$this->transformPost($template, "Alice's tea", 'Tea & cake')],
            'pagination' => null,
        ]);

        $this->assertStringContainsString('Alice&#039;s tea', $html);
        $this->assertStringContainsString('<p class="truncate">Tea &amp; cake</p>', $html);
        $this->assertStringNotContainsString('&amp;#039;', $html);
    }

    private function assertPostCardTextIsCut(string $template): void
    {
        $this->generateModule($template);

        $excerpt = $this->transformPost($template, 'Tea', str_repeat('Tea and cake. ', 20))['excerpt'];

        $this->assertSame(160, mb_strlen($excerpt));
        $this->assertStringStartsWith('Tea and cake. Tea and cake.', $excerpt);
        $this->assertStringEndsWith('…', $excerpt);

        $excerpt = $this->transformPost($template, 'Tea', str_repeat('日本語のテキスト。', 30))['excerpt'];

        $this->assertSame(160, mb_strlen($excerpt));
    }

    private function assertMyPostsShowsTheTitleEscapedOnce(string $template): void
    {
        $this->generateModule($template);

        $html = view()->renderPartial('post/my-posts', [
            'posts' => [$this->transformPost($template, "Alice's tea", 'Tea')],
        ]);

        $this->assertStringContainsString('Alice&#039;s tea', $html);
        $this->assertStringNotContainsString('&amp;', $html);
    }

    private function generateModule(string $template): void
    {
        if (self::$generated !== self::MODULES[$template]) {
            self::removeModule();

            (new ModuleManager(self::MODULES[$template], $template, true))->create();

            self::$generated = self::MODULES[$template];
        }

        $route = new Route(['GET'], '/posts', 'PostController', 'posts');
        $route->module(self::MODULES[$template]);

        request()->create('GET', '/posts');
        request()->setMatchedRoute(new MatchedRoute($route, []));
    }

    private static function removeModule(): void
    {
        if (self::$generated === null) {
            return;
        }

        $modulesConfigPath = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'modules.php';

        $moduleConfigs = require $modulesConfigPath;
        unset($moduleConfigs[self::$generated]);

        file_put_contents($modulesConfigPath, "<?php\n\nreturn " . export($moduleConfigs) . ";\n");

        // No warning if Windows keeps a folder: printed here, it would stop later tests from starting a session
        @deleteDirectoryWithFiles(PROJECT_ROOT . DS . 'modules' . DS . self::$generated);

        self::$generated = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPost(string $template, string $title, string $content): array
    {
        $module = self::MODULES[$template];
        $transformer = "Quantum\\Tests\\_root\\modules\\{$module}\\Transformers\\PostTransformer";

        return (new $transformer())->transform((object) [
            'uuid' => 'post-1',
            'title' => $title,
            'content' => $content,
            'image' => null,
            'user_directory' => 'user-1',
            'updated_at' => '2026-12-17 10:00:00',
            'firstname' => 'John',
            'lastname' => 'Doe',
        ]);
    }
}
