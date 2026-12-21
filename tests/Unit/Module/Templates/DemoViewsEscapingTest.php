<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Quantum\Database\Adapters\Idiorm\IdiormDbal;
use Quantum\View\Factories\ViewFactory;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Module\ModuleManager;
use Quantum\Router\MatchedRoute;
use Quantum\Router\Route;
use Mockery;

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

    private const SCRIPT = '"><script>alert(1)</script>';

    private const ESCAPED_SCRIPT = '&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;';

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

    public function testSingleAuthorSinglePostEscapesAllButTheContent(): void
    {
        $this->assertSinglePostEscapesAllButTheContent('DemoWebSingle');
    }

    public function testSingleAuthorPostFormEscapesTheOldInput(): void
    {
        $this->assertFormEscapesTheOldInput('DemoWebSingle', 'post/form', ['title', 'content'], ['referer' => '/posts']);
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

        $html = view()->renderPartial('post/single', [
            'post' => $this->transformPost('DemoWebMulti', 'Tea', 'Tea'),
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

    public function testMultiAuthorSinglePostEscapesAllButTheContent(): void
    {
        $this->assertSinglePostEscapesAllButTheContent('DemoWebMulti');
    }

    public function testMultiAuthorFormsEscapeTheOldInput(): void
    {
        $this->assertFormEscapesTheOldInput('DemoWebMulti', 'post/form', ['title', 'content'], ['referer' => '/posts']);
        $this->assertFormEscapesTheOldInput('DemoWebMulti', 'auth/signup', ['username', 'firstname', 'lastname']);
        $this->assertFormEscapesTheOldInput('DemoWebMulti', 'post/partials/comment-form', ['content'], ['post' => ['uuid' => 'post-1']]);
    }

    private function assertSinglePostEscapesAllButTheContent(string $template): void
    {
        $html = $this->singlePostPage($template, 'Tea ' . self::SCRIPT, '**Green** tea <script>alert(1)</script>', 'Doe ' . self::SCRIPT);

        $this->assertStringContainsString('<h1 class="single-blog-title">Tea ' . self::ESCAPED_SCRIPT . '</h1>', $html);
        $this->assertStringContainsString('John Doe ' . self::ESCAPED_SCRIPT, $html);
        $this->assertStringContainsString('<strong>Green</strong> tea', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }

    /**
     * @param array<string> $fields
     * @param array<string, mixed> $params
     */
    private function assertFormEscapesTheOldInput(string $template, string $view, array $fields, array $params = []): void
    {
        $this->generateModule($template);

        redirectWith('/', array_fill_keys($fields, self::SCRIPT));

        $html = view()->renderPartial($view, $params);

        $this->assertSame(count($fields), substr_count($html, self::ESCAPED_SCRIPT), $view);
        $this->assertStringNotContainsString('<script>alert(1)', $html, $view);
    }

    /**
     * Runs PostController::post(), which decides what the page gets unescaped
     */
    private function singlePostPage(string $template, string $title, string $content, string $lastname): string
    {
        $this->generateModule($template);

        $namespace = 'Quantum\\Tests\\_root\\modules\\' . self::MODULES[$template];

        IdiormDbal::connect(['driver' => 'sqlite', 'database' => ':memory:']);
        IdiormDbal::execute('CREATE TABLE users (id INTEGER PRIMARY KEY, uuid TEXT, firstname TEXT, lastname TEXT, image TEXT)');
        IdiormDbal::execute('CREATE TABLE comments (id INTEGER PRIMARY KEY, uuid TEXT, post_uuid TEXT, user_uuid TEXT, content TEXT, created_at TEXT)');

        $post = model($namespace . '\\Models\\Post')->create();

        foreach ([
            'uuid' => 'post-1',
            'title' => $title,
            'content' => $content,
            'image' => null,
            'updated_at' => '2026-12-17 10:00:00',
            'firstname' => 'John',
            'lastname' => $lastname,
        ] as $field => $value) {
            $post->$field = $value;
        }

        $transformer = $namespace . '\\Transformers\\PostTransformer';

        $postService = Mockery::mock($namespace . '\\Services\\PostService');
        $postService->shouldReceive('getPost')->with('post-1')->andReturn($post);
        $postService->shouldReceive('transformData')->andReturnUsing(fn (array $posts): array => transform($posts, new $transformer()));

        $view = ViewFactory::get();
        $view->setLayout('post/partials/back');

        $controllerClass = $namespace . '\\Controllers\\PostController';

        $controller = new $controllerClass();
        $controller->postService = $postService;
        $this->setPrivateProperty($controller, 'view', $view);

        $controller->post(request(), 'post-1');

        IdiormDbal::execute('DROP TABLE users');
        IdiormDbal::execute('DROP TABLE comments');

        return $view->getContent();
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
