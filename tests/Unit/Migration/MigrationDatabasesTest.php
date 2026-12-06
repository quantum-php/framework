<?php

namespace Quantum\Tests\Unit\Migration;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Database\Factories\TableFactory;
use Quantum\Migration\MigrationManager;
use Quantum\Migration\MigrationTable;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Database\Database;
use Quantum\Config\Setup;
use PDOException;
use PDO;

/**
 * Runs migrations shaped like the starter project's on each database the schema builder supports.
 * MySQL and PostgreSQL need a local server (127.0.0.1, database, user and password `quantum`);
 * without one their cases are skipped.
 */
// the database connection is static, so each database gets its own process
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class MigrationDatabasesTest extends AppTestCase
{
    private const CONNECTIONS = [
        'mysql' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'dbname' => 'quantum',
            'username' => 'quantum',
            'password' => 'quantum',
            'charset' => 'utf8mb4',
        ],
        'pgsql' => [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'dbname' => 'quantum',
            'username' => 'quantum',
            'password' => 'quantum',
            'charset' => 'utf8',
        ],
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ],
    ];

    private const TABLES = ['comments', 'posts', 'users', MigrationTable::TABLE];

    private const MIGRATIONS = [
        'create_table_users_1669639740' => [
            'table' => 'users',
            'up' => <<<'UP'
                $table = $tableFactory->create('users');
                $table->addColumn('id', 'integer')->primary()->autoIncrement();
                $table->addColumn('uuid', 'char', 36);
                $table->addColumn('firstname', 'varchar', 255);
                $table->addColumn('lastname', 'varchar', 255);
                $table->addColumn('role', 'varchar', 255);
                $table->addColumn('email', 'varchar', 255);
                $table->addColumn('password', 'varchar', 255);
                $table->addColumn('activation_token', 'varchar', 255)->nullable();
                $table->addColumn('remember_token', 'varchar', 255)->nullable();
                $table->addColumn('access_token', 'varchar', 255)->nullable();
                $table->addColumn('refresh_token', 'varchar', 255)->nullable();
                $table->addColumn('reset_token', 'varchar', 255)->nullable();
                $table->addColumn('otp', 'integer')->nullable();
                $table->addColumn('otp_token', 'varchar', 255)->nullable();
                $table->addColumn('otp_expires', 'timestamp')->nullable();
                UP,
        ],
        'create_table_posts_1669639752' => [
            'table' => 'posts',
            'up' => <<<'UP'
                $table = $tableFactory->create('posts');
                $table->addColumn('id', 'integer')->primary()->autoIncrement();
                $table->addColumn('uuid', 'char', 36);
                $table->addColumn('user_uuid', 'varchar', 36)->index();
                $table->addColumn('title', 'varchar', 255);
                $table->addColumn('content', 'text');
                $table->addColumn('image', 'varchar', 255);
                $table->addColumn('updated_at', 'timestamp');
                UP,
        ],
        'create_table_comments_1698145440' => [
            'table' => 'comments',
            'up' => <<<'UP'
                $table = $tableFactory->create('comments');
                $table->addColumn('id', 'integer')->primary()->autoIncrement();
                $table->addColumn('uuid', 'char', 36);
                $table->addColumn('post_uuid', 'char', 36)->index();
                $table->addColumn('user_uuid', 'char', 36)->index();
                $table->addColumn('content', 'text');
                $table->addColumn('created_at', 'timestamp');
                UP,
        ],
    ];

    private string $migrationDir;

    /**
     * The migration files this test wrote, the only ones it removes
     * @var array<int, string>
     */
    private array $writtenFiles = [];

    public function setUp(): void
    {
        parent::setUp();

        if (!config()->has('database')) {
            config()->import(new Setup('config', 'database'));
        }

        $this->migrationDir = base_dir() . DS . 'migrations';

        if (!is_dir($this->migrationDir)) {
            mkdir($this->migrationDir, 0777, true);
        }
    }

    public function tearDown(): void
    {
        foreach ($this->writtenFiles as $file) {
            unlink($file);
        }

        parent::tearDown();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function databases(): array
    {
        return ['mysql' => ['mysql'], 'pgsql' => ['pgsql'], 'sqlite' => ['sqlite']];
    }

    #[DataProvider('databases')]
    public function testMigrateUpAndDownOnAnEmptyDatabase(string $driver): void
    {
        $this->useDatabase($driver);

        try {
            $this->writeMigrations();

            $this->assertSame(3, (new MigrationManager())->applyMigrations(MigrationManager::UPGRADE));

            foreach (['users', 'posts', 'comments'] as $table) {
                $this->assertTrue((new TableFactory())->checkTableExists($table), $table . ' is created');
            }

            $migrations = Database::query('SELECT migration FROM ' . MigrationTable::TABLE . ' ORDER BY id');
            $this->assertSame(['create_table_users_1669639740', 'create_table_posts_1669639752', 'create_table_comments_1698145440'], array_column($migrations, 'migration'));

            foreach (['u1', 'u2'] as $uuid) {
                Database::execute("INSERT INTO users (uuid, firstname, lastname, role, email, password) VALUES ('" . $uuid . "', 'A', 'B', 'admin', 'a@b.c', 'secret')");
            }

            $this->assertSame([1, 2], array_map('intval', array_column(Database::query('SELECT id FROM users ORDER BY id'), 'id')));

            $this->assertSame(3, (new MigrationManager())->applyMigrations(MigrationManager::DOWNGRADE));

            foreach (['users', 'posts', 'comments'] as $table) {
                $this->assertFalse((new TableFactory())->checkTableExists($table), $table . ' is dropped');
            }

            $this->assertSame([], Database::query('SELECT migration FROM ' . MigrationTable::TABLE));
        } finally {
            $this->dropTables();
        }
    }

    /**
     * Points the application at the database, or skips the test when its server cannot be reached
     */
    private function useDatabase(string $driver): void
    {
        $connection = self::CONNECTIONS[$driver];

        if (!in_array($driver, PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('The pdo_' . $driver . ' extension is not loaded');
        }

        if ($driver !== 'sqlite') {
            try {
                new PDO($driver . ':host=' . $connection['host'] . ';dbname=' . $connection['dbname'], $connection['username'], $connection['password']);
            } catch (PDOException $e) {
                $this->markTestSkipped('No ' . $driver . ' server: ' . $e->getMessage());
            }
        }

        config()->set('database.default', $driver);
        config()->set('database.' . $driver, $connection);

        $this->dropTables();
    }

    private function dropTables(): void
    {
        foreach (self::TABLES as $table) {
            Database::execute('DROP TABLE IF EXISTS ' . $table);
        }
    }

    /**
     * Writes the migrations, each dropping its table on the way down; skips the test when a file of the same name exists
     */
    private function writeMigrations(): void
    {
        foreach (array_keys(self::MIGRATIONS) as $className) {
            if (is_file($this->migrationDir . DS . $className . '.php')) {
                $this->markTestSkipped('The migration file ' . $className . '.php already exists');
            }
        }

        foreach (self::MIGRATIONS as $className => $migration) {
            $content = "<?php\n"
                . 'class ' . $className . " extends \\Quantum\\Migration\\Migration\n"
                . "{\n"
                . "    public function up(\\Quantum\\Database\\Factories\\TableFactory \$tableFactory): void\n"
                . "    {\n"
                . $migration['up'] . "\n"
                . "    }\n\n"
                . "    public function down(\\Quantum\\Database\\Factories\\TableFactory \$tableFactory): void\n"
                . "    {\n"
                . "        \$tableFactory->drop('" . $migration['table'] . "');\n"
                . "    }\n"
                . "}\n";

            file_put_contents($this->migrationDir . DS . $className . '.php', $content);

            $this->writtenFiles[] = $this->migrationDir . DS . $className . '.php';
        }
    }
}
