<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Quantum\Database\Adapters\Sleekdb\SleekDbal;
use Quantum\Database\Adapters\Idiorm\IdiormDbal;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Module\ModuleManager;
use Quantum\Service\Service;
use Quantum\Config\Setup;

class DemoServicesTemplatesTest extends AppTestCase
{
    private array $tables = [
        'users',
        'posts',
        'comments',
    ];

    /**
     * The modules generated from the templates, kept until the last test
     * @var array<int, string>
     */
    private static array $modules = [];

    private string $module;

    private string $dbal;

    public function tearDown(): void
    {
        foreach ($this->tables as $table) {
            (new $this->dbal($table))->truncate();
        }

        $this->dbal::disconnect();

        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        $modulesConfigPath = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'modules.php';

        $moduleConfigs = array_diff_key(require $modulesConfigPath, array_flip(self::$modules));

        file_put_contents($modulesConfigPath, "<?php\n\nreturn " . export($moduleConfigs) . ";\n");

        foreach (self::$modules as $module) {
            // No warning if Windows keeps a folder: printed here, it would stop later tests from starting a session
            @deleteDirectoryWithFiles(PROJECT_ROOT . DS . 'modules' . DS . $module);
        }

        self::$modules = [];
    }

    #[DataProvider('templatesAndDatabases')]
    public function testPostsComeWithTheirOwnImageAndDateNewestFirst(string $template, string $database): void
    {
        $this->generateModule($template);
        $this->setUpDatabase($database);

        $posts = $this->service('Post')->getPosts();

        $this->assertSame(['post-2', 'post-3', 'post-1'], $this->values($posts, 'uuid'));
        $this->assertSame(['two.jpg', 'three.jpg', 'one.jpg'], $this->values($posts, 'image'));
        $this->assertSame(
            ['2026-03-03 10:00:00', '2026-02-02 10:00:00', '2026-01-01 10:00:00'],
            $this->values($posts, 'updated_at')
        );
        $this->assertSame(['Jane', 'John', 'John'], $this->values($posts, 'firstname'));
        $this->assertSame(['user-2', 'user-1', 'user-1'], $this->values($posts, 'user_directory'));
    }

    #[DataProvider('templatesAndDatabases')]
    public function testPostsAreSearchedAndPaged(string $template, string $database): void
    {
        $this->generateModule($template);
        $this->setUpDatabase($database);

        $found = $this->service('Post')->getPosts(null, null, 'sea');
        $firstPage = $this->service('Post')->getPosts(2, 1);
        $secondPage = $this->service('Post')->getPosts(2, 2);

        $this->assertSame(['post-3', 'post-1'], $this->values($found, 'uuid'));
        $this->assertSame(['post-2', 'post-3'], $this->values($firstPage->data(), 'uuid'));
        $this->assertSame(['post-1'], $this->values($secondPage->data(), 'uuid'));
    }

    #[DataProvider('templatesAndDatabases')]
    public function testOnePostAndThePostsOfAUserAreFound(string $template, string $database): void
    {
        $this->generateModule($template);
        $this->setUpDatabase($database);

        $post = $this->service('Post')->getPost('post-1');
        $userPosts = $this->service('Post')->getMyPosts('user-1');

        $this->assertSame('one.jpg', $post->prop('image'));
        $this->assertSame('2026-01-01 10:00:00', $post->prop('updated_at'));
        $this->assertSame('John', $post->prop('firstname'));

        $this->assertEqualsCanonicalizing(['one.jpg', 'three.jpg'], $this->values($userPosts, 'image'));
    }

    #[DataProvider('templatesAndDatabases')]
    public function testCommentsComeOldestFirst(string $template, string $database): void
    {
        $this->generateModule($template);
        $this->setUpDatabase($database);

        $comments = $this->service('Comment')->getCommentsByPost('post-1');

        $this->assertSame(['comment-2', 'comment-1'], $this->values($comments, 'uuid'));
        $this->assertSame(['jane.jpg', 'john.jpg'], $this->values($comments, 'image'));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function templatesAndDatabases(): array
    {
        return [
            'DemoWebMulti on SQLite' => ['DemoWebMulti', 'sqlite'],
            'DemoWebMulti on SleekDB' => ['DemoWebMulti', 'sleekdb'],
            'DemoApiMulti on SQLite' => ['DemoApiMulti', 'sqlite'],
            'DemoApiMulti on SleekDB' => ['DemoApiMulti', 'sleekdb'],
        ];
    }

    private function generateModule(string $template): void
    {
        $this->module = $template;

        if (!in_array($template, self::$modules, true)) {
            (new ModuleManager($template, $template, true))->create();

            self::$modules[] = $template;
        }
    }

    private function service(string $name): Service
    {
        return service("Quantum\\Tests\\_root\\modules\\{$this->module}\\Services\\{$name}Service");
    }

    private function setUpDatabase(string $database): void
    {
        if (!config()->has('database')) {
            config()->import(new Setup('config', 'database'));
        }

        config()->set('database.default', $database);

        if ($database === 'sqlite') {
            $this->dbal = IdiormDbal::class;

            IdiormDbal::connect(['driver' => 'sqlite', 'database' => ':memory:']);

            $this->createUsersTable();
            $this->createPostsTable();
            $this->createCommentsTable();
        } else {
            $this->dbal = SleekDbal::class;

            SleekDbal::connect(config()->get('database.sleekdb'));
        }

        $this->seedUsers();
        $this->seedPosts();
        $this->seedComments();
    }

    private function createUsersTable(): void
    {
        IdiormDbal::execute('CREATE TABLE IF NOT EXISTS users (
                        id INTEGER PRIMARY KEY,
                        uuid VARCHAR(255),
                        firstname VARCHAR(255),
                        lastname VARCHAR(255),
                        image VARCHAR(255),
                        created_at DATETIME,
                        updated_at DATETIME
                    )');
    }

    private function createPostsTable(): void
    {
        IdiormDbal::execute('CREATE TABLE IF NOT EXISTS posts (
                        id INTEGER PRIMARY KEY,
                        uuid VARCHAR(255),
                        user_uuid VARCHAR(255),
                        title VARCHAR(255),
                        content VARCHAR(255),
                        image VARCHAR(255),
                        created_at DATETIME,
                        updated_at DATETIME,
                        deleted_at DATETIME
                    )');
    }

    private function createCommentsTable(): void
    {
        IdiormDbal::execute('CREATE TABLE IF NOT EXISTS comments (
                        id INTEGER PRIMARY KEY,
                        uuid VARCHAR(255),
                        post_uuid VARCHAR(255),
                        user_uuid VARCHAR(255),
                        content VARCHAR(255),
                        created_at DATETIME,
                        updated_at DATETIME,
                        deleted_at DATETIME
                    )');
    }

    private function seedUsers(): void
    {
        $rows = [
            [
                'uuid' => 'user-1',
                'firstname' => 'John',
                'lastname' => 'Doe',
                'image' => 'john.jpg',
                'created_at' => '2025-01-01 10:00:00',
                'updated_at' => '2026-09-09 10:00:00',
            ],
            [
                'uuid' => 'user-2',
                'firstname' => 'Jane',
                'lastname' => 'Roe',
                'image' => 'jane.jpg',
                'created_at' => '2025-01-02 10:00:00',
                'updated_at' => '2025-01-02 10:00:00',
            ],
        ];

        foreach ($rows as $row) {
            $record = new $this->dbal('users');
            $record->create();

            foreach ($row as $column => $value) {
                $record->prop($column, $value);
            }

            $record->save();
        }
    }

    private function seedPosts(): void
    {
        $rows = [
            [
                'uuid' => 'post-1',
                'user_uuid' => 'user-1',
                'title' => 'By the sea',
                'content' => 'Waves',
                'image' => 'one.jpg',
                'created_at' => '2026-01-01 10:00:00',
                'updated_at' => '2026-01-01 10:00:00',
                'deleted_at' => null,
            ],
            [
                'uuid' => 'post-2',
                'user_uuid' => 'user-2',
                'title' => 'Mountains',
                'content' => 'Snow',
                'image' => 'two.jpg',
                'created_at' => '2026-01-02 10:00:00',
                'updated_at' => '2026-03-03 10:00:00',
                'deleted_at' => null,
            ],
            [
                'uuid' => 'post-3',
                'user_uuid' => 'user-1',
                'title' => 'Boats',
                'content' => 'At sea',
                'image' => 'three.jpg',
                'created_at' => '2026-01-03 10:00:00',
                'updated_at' => '2026-02-02 10:00:00',
                'deleted_at' => null,
            ],
        ];

        foreach ($rows as $row) {
            $record = new $this->dbal('posts');
            $record->create();

            foreach ($row as $column => $value) {
                $record->prop($column, $value);
            }

            $record->save();
        }
    }

    private function seedComments(): void
    {
        $rows = [
            [
                'uuid' => 'comment-1',
                'post_uuid' => 'post-1',
                'user_uuid' => 'user-1',
                'content' => 'Second',
                'created_at' => '2026-04-02 10:00:00',
                'updated_at' => '2026-04-02 10:00:00',
                'deleted_at' => null,
            ],
            [
                'uuid' => 'comment-2',
                'post_uuid' => 'post-1',
                'user_uuid' => 'user-2',
                'content' => 'First',
                'created_at' => '2026-04-01 10:00:00',
                'updated_at' => '2026-04-01 10:00:00',
                'deleted_at' => null,
            ],
        ];

        foreach ($rows as $row) {
            $record = new $this->dbal('comments');
            $record->create();

            foreach ($row as $column => $value) {
                $record->prop($column, $value);
            }

            $record->save();
        }
    }

    /**
     * @return array<int, mixed>
     */
    private function values(iterable $records, string $column): array
    {
        $values = [];

        foreach ($records as $record) {
            $values[] = $record->prop($column);
        }

        return $values;
    }
}
