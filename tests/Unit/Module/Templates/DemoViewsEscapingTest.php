<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Quantum\Database\Adapters\Idiorm\IdiormDbal;
use Quantum\View\Factories\ViewFactory;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Module\ModuleManager;
use Quantum\Router\MatchedRoute;
use Quantum\Router\Route;
use Mockery;

class DemoViewsEscapingTest extends AppTestCase
{
    private const MODULE = 'EscapingDemo';

    private const SCRIPT = '"><script>alert(1)</script>';

    private const ESCAPED_SCRIPT = '&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;';

    /**
     * The module is generated once: Windows may keep a removed module folder until the run ends
     */
    private static bool $generated = false;

    public static function tearDownAfterClass(): void
    {
        // No warning if Windows keeps a folder: printed here, it would stop later tests from starting a session
        @deleteDirectoryWithFiles(PROJECT_ROOT . DS . 'modules' . DS . self::MODULE);

        self::$generated = false;
    }

    public function setUp(): void
    {
        parent::setUp();

        if (!self::$generated) {
            (new ModuleManager(self::MODULE, 'DemoWeb', true))->writeContents();

            self::$generated = true;
        }

        $route = new Route(['GET'], '/posts', 'PostController', 'posts');
        $route->module(self::MODULE);

        request()->create('GET', '/posts');
        request()->setMatchedRoute(new MatchedRoute($route, []));
    }

    public function testSinglePostPageEscapesTheTitleAndTheAuthor(): void
    {
        $html = $this->singlePostPage('Tea ' . self::SCRIPT, 'Some text', 'Doe ' . self::SCRIPT);

        $this->assertStringContainsString('<h1 class="single-blog-title">Tea ' . self::ESCAPED_SCRIPT . '</h1>', $html);
        $this->assertStringContainsString('John Doe ' . self::ESCAPED_SCRIPT, $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }

    public function testSinglePostPageKeepsTheHtmlOfTheContent(): void
    {
        $html = $this->singlePostPage('Tea', '**Green** tea <script>alert(1)</script>', 'Doe');

        $this->assertStringContainsString('<strong>Green</strong> tea', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }

    /**
     * @dataProvider formProvider
     * @param array<string> $fields
     * @param array<string, mixed> $params
     */
    public function testFormsEscapeTheOldInput(string $view, array $fields, array $params): void
    {
        redirectWith('/', array_fill_keys($fields, self::SCRIPT));

        $html = view()->renderPartial($view, $params);

        $this->assertSame(count($fields), substr_count($html, self::ESCAPED_SCRIPT));
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }

    /**
     * @return array<string, array{0: string, 1: array<string>, 2: array<string, mixed>}>
     */
    public static function formProvider(): array
    {
        return [
            'sign-up' => ['auth/signup', ['username', 'firstname', 'lastname'], []],
            'post' => ['post/form', ['title', 'content'], ['referer' => '/posts']],
            'comment' => ['post/partials/comment-form', ['content'], ['post' => ['uuid' => 'post-1']]],
        ];
    }

    public function testPostFormShowsTheSavedPostEscapedOnce(): void
    {
        $html = view()->renderPartial('post/form', [
            'post' => ['uuid' => 'post-1', 'title' => "Alice's tea", 'content' => 'Tea & cake', 'image' => null],
            'referer' => '/posts',
        ]);

        $this->assertStringContainsString('value="Alice&#039;s tea"', $html);
        $this->assertStringContainsString('>Tea &amp; cake</textarea>', $html);
    }

    /**
     * Runs PostController::post(), which decides what the page gets unescaped
     */
    private function singlePostPage(string $title, string $content, string $lastname): string
    {
        $namespace = 'Quantum\\Tests\\_root\\modules\\' . self::MODULE;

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

        $controller->post(request(), null, 'post-1');

        IdiormDbal::execute('DROP TABLE users');
        IdiormDbal::execute('DROP TABLE comments');

        return $view->getContent();
    }
}
