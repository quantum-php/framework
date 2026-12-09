<?php

namespace Quantum\Tests\Unit\Migration;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use Quantum\Database\Exceptions\DatabaseException;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Database\Factories\TableFactory;
use Quantum\Migration\MigrationManager;
use Quantum\Migration\MigrationTable;
use Quantum\Database\Schemas\Table;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Database\Enums\Type;
use Quantum\Database\Enums\Key;
use Quantum\Database\Database;
use Quantum\Config\Setup;
use PDOException;
use PDO;

/**
 * Runs migrations shaped like the starter project's on each database the schema builder supports.
 * The SQLite cases use an in-memory database and always run.
 * The MySQL and PostgreSQL cases run only with the environment variable QUANTUM_TEST_DATABASES=1
 * and a local server (127.0.0.1, database, user and password `quantum`).
 * They drop the tables users, posts, comments, migrations, AuditLog, AuditTrail, drafts and items, and the view items_view, of that database.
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

    #[DataProvider('databases')]
    public function testTableIsFoundWhateverTheCaseOfItsName(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['AuditLog', 'AuditTrail']);

        try {
            $tableFactory = new TableFactory();

            $table = $tableFactory->create('AuditLog');
            $table->addColumn('id', 'integer')->primary()->autoIncrement();
            $table->addColumn('action', 'varchar', 255);
            // a Table runs its statements when it is destroyed, as at the end of a migration
            unset($table);

            $this->assertTrue($tableFactory->checkTableExists('AuditLog'));
            $this->assertInstanceOf(Table::class, $tableFactory->get('AuditLog'));

            $this->assertTrue($tableFactory->rename('AuditLog', 'AuditTrail'));
            $this->assertFalse($tableFactory->checkTableExists('AuditLog'));
            $this->assertTrue($tableFactory->checkTableExists('AuditTrail'));

            $this->assertTrue($tableFactory->drop('AuditTrail'));
            $this->assertFalse($tableFactory->checkTableExists('AuditTrail'));
        } finally {
            $this->dropQuotedTables($driver, ['AuditLog', 'AuditTrail']);
        }
    }

    public function testSqliteDropsAColumnThatIndexesUse(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (slug VARCHAR(20), title VARCHAR(20))');
            Database::execute('CREATE UNIQUE INDEX items_slug ON items (slug)');
            Database::execute('CREATE INDEX items_both ON items (title, slug)');
            Database::execute('CREATE INDEX items_title ON items (title)');
            Database::execute("INSERT INTO items (slug, title) VALUES ('a', 'first')");

            $table = (new TableFactory())->get('items');
            $table->dropColumn('SLUG');
            unset($table);

            $this->assertSame(['title'], Database::fetchColumns('items'));
            $this->assertSame([['title' => 'first']], Database::query('SELECT title FROM items'));
            $this->assertTrue($this->indexNameIsTaken('items_title', 'title'), 'the other index stays');
            $this->assertFalse($this->indexNameIsTaken('items_slug', 'title'));
            $this->assertFalse($this->indexNameIsTaken('items_both', 'title'));
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testSqliteKeepsTheIndexOfAColumnRenamedAwayFromADroppedName(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (slug VARCHAR(20), draft VARCHAR(20))');
            Database::execute('CREATE UNIQUE INDEX items_slug ON items (slug)');

            $table = (new TableFactory())->get('items');
            $table->renameColumn('slug', 'legacy');
            $table->renameColumn('draft', 'slug');
            $table->dropColumn('slug');
            unset($table);

            $this->assertSame(['legacy'], Database::fetchColumns('items'));
            $this->assertTrue($this->indexNameIsTaken('items_slug', 'legacy'), 'the index of the kept column stays');
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testSqliteReplacesAnIndexedColumn(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (slug VARCHAR(20), new_slug VARCHAR(20))');
            Database::execute('CREATE INDEX items_slug ON items (slug)');

            $table = (new TableFactory())->get('items');
            $table->dropColumn('slug');
            $table->renameColumn('new_slug', 'slug');
            unset($table);

            $this->assertSame(['slug'], Database::fetchColumns('items'));
            $this->assertFalse($this->indexNameIsTaken('items_slug', 'slug'));
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testSqliteKeepsTheIndexOfARenamedColumnWhenItsOldNameIsAddedAndDropped(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (slug VARCHAR(20))');
            Database::execute('CREATE UNIQUE INDEX items_slug ON items (slug)');

            $table = (new TableFactory())->get('items');
            $table->renameColumn('slug', 'legacy');
            $table->addColumn('slug', 'text')->nullable();
            $table->dropColumn('slug');
            unset($table);

            $this->assertSame(['legacy'], Database::fetchColumns('items'));
            $this->assertTrue($this->indexNameIsTaken('items_slug', 'legacy'), 'the index of the kept column stays');
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testSqliteDropsAColumnAndItsIndexNamedByTheMigration(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (slug VARCHAR(20), title VARCHAR(20))');
            Database::execute('CREATE INDEX items_slug ON items (slug)');

            $table = (new TableFactory())->get('items');
            $table->dropIndex('Items_Slug');
            $table->dropColumn('slug');
            unset($table);

            $this->assertSame(['title'], Database::fetchColumns('items'));
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testSqliteKeepsTheIndexesWhenDroppingAColumnFails(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (id INTEGER PRIMARY KEY, slug VARCHAR(20))');
            Database::execute('CREATE INDEX items_slug ON items (slug)');

            try {
                $table = (new TableFactory())->get('items');
                $table->dropColumn('slug');
                $table->dropColumn('id');
                unset($table);
                $this->fail('SQLite cannot drop a primary key column');
            } catch (DatabaseException $e) {
                $this->assertStringContainsString('PRIMARY KEY', $e->getMessage());
            }

            $this->assertSame(['id', 'slug'], Database::fetchColumns('items'));
            $this->assertTrue($this->indexNameIsTaken('items_slug', 'slug'));
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testSqliteRefusesAPrimaryKeyOnAnExistingTable(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (id INTEGER)');

            try {
                $table = (new TableFactory())->get('items');
                $table->addColumn('slug', 'varchar', 255)->nullable();
                $table->addIndex('id', Key::PRIMARY);
                unset($table);
                $this->fail('SQLite cannot add a primary key to an existing table');
            } catch (DatabaseException $e) {
                $this->assertStringContainsString('a primary key on an existing table', $e->getMessage());
            }

            // refused before any statement ran
            $this->assertSame(['id'], Database::fetchColumns('items'));
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testSqliteFindsATableInAnyCase(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (id INTEGER)');

            // SQLite table names do not depend on case
            $this->assertTrue((new TableFactory())->checkTableExists('Items'));
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    public function testPgsqlFindsATableInALaterSchemaOfTheSearchPath(): void
    {
        $this->useDatabase('pgsql');
        $this->dropQuotedTables('pgsql', ['items']);

        // a new name without IF NOT EXISTS, so only a schema this test created is dropped
        $schema = 'quantum_test_' . uniqid();
        Database::execute('CREATE SCHEMA ' . $schema);

        try {
            Database::execute('CREATE TABLE public.items (id INTEGER)');
            Database::execute('SET search_path TO ' . $schema . ', public');

            $this->assertTrue((new TableFactory())->checkTableExists('items'));
        } finally {
            Database::execute('SET search_path TO public');
            Database::execute('DROP SCHEMA ' . $schema);
            $this->dropQuotedTables('pgsql', ['items']);
        }
    }

    #[DataProvider('databases')]
    public function testLookupFindsOnlyTables(string $driver): void
    {
        $this->useDatabase($driver);
        Database::execute('DROP VIEW IF EXISTS items_view');

        try {
            $tableFactory = new TableFactory();

            // PostgreSQL reads an unquoted user as CURRENT_USER
            $this->assertFalse($tableFactory->checkTableExists('user'));

            Database::beginTransaction();

            try {
                $this->assertFalse($tableFactory->checkTableExists('missing'));

                // the lookup did not break the open transaction
                $this->assertSame([['one' => 1]], array_map(fn (array $row): array => ['one' => (int) $row['one']], Database::query('SELECT 1 AS one')));
            } finally {
                Database::rollback();
            }

            Database::execute('CREATE VIEW items_view AS SELECT 1 AS one');
            $this->assertFalse($tableFactory->checkTableExists('items_view'), 'a view is not a table');
        } finally {
            Database::execute('DROP VIEW IF EXISTS items_view');
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function databasesWithSchemaTransactions(): array
    {
        return ['pgsql' => ['pgsql'], 'sqlite' => ['sqlite']];
    }

    #[DataProvider('databasesWithSchemaTransactions')]
    public function testFailedIndexLeavesNoTable(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['drafts']);

        try {
            $tableFactory = new TableFactory();

            // index names are shared by the whole database here, so this name is taken for posts.title
            Database::execute('CREATE TABLE drafts (title VARCHAR(255))');
            Database::execute('CREATE INDEX posts_title_index ON drafts (title)');

            $table = $tableFactory->create('posts');
            $table->addColumn('id', 'integer')->primary()->autoIncrement();
            $table->addColumn('title', 'varchar', 255)->index();

            try {
                // a Table runs its statements when it is destroyed, as at the end of a migration
                unset($table);
                $this->fail('The CREATE INDEX of posts should fail');
            } catch (DatabaseException) {
            }

            $this->assertFalse($tableFactory->checkTableExists('posts'));
        } finally {
            $this->dropTables();
            $this->dropQuotedTables($driver, ['drafts']);
        }
    }

    #[DataProvider('databasesWithSchemaTransactions')]
    public function testTableIsSavedInATransactionTheCallerOpened(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            Database::beginTransaction();

            $table = (new TableFactory())->create('items');
            $table->addColumn('id', 'integer')->primary()->autoIncrement();
            $table->addColumn('name', 'varchar', 100)->index();
            // a Table runs its statements when it is destroyed, as at the end of a migration
            unset($table);

            $this->assertTrue(Database::inTransaction(), 'the caller\'s transaction is still open');

            Database::rollback();

            // the table was part of the caller's transaction, so its rollback removed it
            $this->assertFalse((new TableFactory())->checkTableExists('items'));
        } finally {
            if (Database::inTransaction()) {
                Database::rollback();
            }

            $this->dropQuotedTables($driver, ['items']);
        }
    }

    /**
     * A primary key over two columns; SQLite cannot auto-increment a column of such a key
     * @return array<string, array{string, bool}>
     */
    public static function compositePrimaryKeys(): array
    {
        return [
            'mysql' => ['mysql', false],
            'pgsql' => ['pgsql', false],
            'sqlite' => ['sqlite', false],
            'mysql with auto-increment' => ['mysql', true],
            'pgsql with auto-increment' => ['pgsql', true],
        ];
    }

    #[DataProvider('compositePrimaryKeys')]
    public function testCompositePrimaryKeyIsOneKey(string $driver, bool $autoIncrement): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $table = (new TableFactory())->create('items');
            $table->addColumn('id', 'integer');

            if ($autoIncrement) {
                $table->autoIncrement();
            } else {
                $table->primary();
            }

            $table->addColumn('tenant_id', 'integer')->primary();
            // a Table runs its statements when it is destroyed, as at the end of a migration
            unset($table);

            $this->assertTrue(Database::execute('INSERT INTO items (id, tenant_id) VALUES (1, 1)'));
            $this->assertTrue(Database::execute('INSERT INTO items (id, tenant_id) VALUES (1, 2)'), 'the same id with another tenant');

            $this->expectException(DatabaseException::class);
            Database::execute('INSERT INTO items (id, tenant_id) VALUES (1, 1)');
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    #[DataProvider('databasesWithoutSqlite')]
    public function testAddCompositePrimaryKeyToAnExistingTable(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $tableFactory = new TableFactory();

            $table = $tableFactory->create('items');
            $table->addColumn('id', 'integer');
            $table->addColumn('tenant_id', 'integer');
            unset($table);

            $table = $tableFactory->get('items');
            $table->addIndex('id', Key::PRIMARY);
            $table->addIndex('tenant_id', Key::PRIMARY);
            unset($table);

            $this->assertTrue(Database::execute('INSERT INTO items (id, tenant_id) VALUES (1, 1)'));
            $this->assertTrue(Database::execute('INSERT INTO items (id, tenant_id) VALUES (1, 2)'), 'the same id with another tenant');

            $this->expectException(DatabaseException::class);
            Database::execute('INSERT INTO items (id, tenant_id) VALUES (1, 1)');
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    /**
     * SQLite cannot add a primary key to an existing table without rebuilding it
     * @return array<string, array{string}>
     */
    public static function databasesWithoutSqlite(): array
    {
        return ['mysql' => ['mysql'], 'pgsql' => ['pgsql']];
    }

    #[DataProvider('databases')]
    public function testDefaultIsStoredAsWritten(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $table = (new TableFactory())->create('items');
            $table->addColumn('id', 'integer')->autoIncrement();
            $table->addColumn('name', 'varchar', 255)->default("O'Brien");
            $table->addColumn('folder', 'varchar', 255)->default('C:\\temp\\');
            // a Table runs its statements when it is destroyed, as at the end of a migration
            unset($table);

            Database::execute('INSERT INTO items (id) VALUES (1)');

            $this->assertSame([['name' => "O'Brien", 'folder' => 'C:\\temp\\']], Database::query('SELECT name, folder FROM items'));
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    #[DataProvider('databases')]
    public function testEveryTypeCanBeCreated(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['types']);

        // the types that need a size or values
        $sizes = ['char' => 36, 'varchar' => 255, 'binary' => 16, 'varbinary' => 255, 'decimal' => '10,2', 'enum' => ['a', 'b']];
        // PostgreSQL has a geometry type only with the PostGIS extension
        $types = array_filter(Type::cases(), fn (Type $type): bool => !($driver === 'pgsql' && $type === Type::GEOMETRY));

        try {
            $table = (new TableFactory())->create('types');

            foreach ($types as $type) {
                $table->addColumn('c_' . $type->value, $type, $sizes[$type->value] ?? null)->nullable();
            }

            unset($table);

            $this->assertCount(count($types), Database::fetchColumns('types'));
        } finally {
            $this->dropQuotedTables($driver, ['types']);
        }
    }

    public function testPgsqlModifiedEnumLosesItsCheckButKeepsOthers(): void
    {
        $this->useDatabase('pgsql');
        $this->dropQuotedTables('pgsql', ['items']);

        try {
            Database::execute('CREATE TABLE items (status VARCHAR(255) NOT NULL, title VARCHAR(20) NOT NULL, CHECK (status <> title))');

            $table = (new TableFactory())->get('items');
            $table->modifyColumn('status', Type::ENUM, ['draft', 'live']);
            unset($table);

            $table = (new TableFactory())->get('items');
            $table->modifyColumn('status', 'varchar', 100);
            unset($table);

            // the enum's check is gone, the one over two columns stays
            Database::execute("INSERT INTO items (status, title) VALUES ('archived', 'a')");

            try {
                Database::execute("INSERT INTO items (status, title) VALUES ('same', 'same')");
                $this->fail('The check over two columns is dropped');
            } catch (DatabaseException) {
                // kept, as it should be
            }

            $this->assertSame([['status' => 'archived']], Database::query('SELECT status FROM items'));
        } finally {
            $this->dropQuotedTables('pgsql', ['items']);
        }
    }

    public function testPgsqlModifyKeepsAHandWrittenCheck(): void
    {
        $this->useDatabase('pgsql');
        $this->dropQuotedTables('pgsql', ['items']);

        try {
            Database::execute('CREATE TABLE items (views INT NOT NULL CHECK (views >= 0))');

            $table = (new TableFactory())->get('items');
            $table->modifyColumn('views', 'bigint');
            unset($table);

            try {
                Database::execute('INSERT INTO items (views) VALUES (-1)');
                $this->fail('The hand-written check is dropped');
            } catch (DatabaseException) {
                // kept, as it should be
            }

            $this->assertSame([], Database::query('SELECT views FROM items'));
        } finally {
            $this->dropQuotedTables('pgsql', ['items']);
        }
    }

    public function testPgsqlEnumGetsANewValue(): void
    {
        $this->useDatabase('pgsql');
        $this->dropQuotedTables('pgsql', ['items']);

        try {
            $table = (new TableFactory())->create('items');
            $table->addColumn('status', Type::ENUM, ['draft', 'live']);
            unset($table);

            $table = (new TableFactory())->get('items');
            $table->modifyColumn('status', Type::ENUM, ['draft', 'live', 'archived']);
            unset($table);

            Database::execute("INSERT INTO items (status) VALUES ('archived')");

            try {
                Database::execute("INSERT INTO items (status) VALUES ('gone')");
                $this->fail('A value outside the enum is stored');
            } catch (DatabaseException) {
                // rejected, as it should be
            }

            $this->assertSame([['status' => 'archived']], Database::query('SELECT status FROM items'));
        } finally {
            $this->dropQuotedTables('pgsql', ['items']);
        }
    }

    #[DataProvider('databases')]
    public function testEnumTakesOnlyItsValues(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $table = (new TableFactory())->create('items');
            $table->addColumn('id', 'integer');
            $table->addColumn('status', Type::ENUM, ['draft', 'live'])->default('draft');
            unset($table);

            $table = (new TableFactory())->get('items');
            $table->addColumn('kind', 'enum', ['post', 'page'])->default('post');
            unset($table);

            Database::execute("INSERT INTO items (id, status, kind) VALUES (1, 'live', 'page')");
            Database::execute('INSERT INTO items (id) VALUES (2)');

            foreach (["INSERT INTO items (id, status) VALUES (3, 'gone')", "INSERT INTO items (id, kind) VALUES (3, 'gone')"] as $sql) {
                try {
                    Database::execute($sql);
                    $this->fail('A value outside the enum is stored: ' . $sql);
                } catch (DatabaseException) {
                    // rejected, as it should be
                }
            }

            $this->assertSame([['status' => 'live', 'kind' => 'page'], ['status' => 'draft', 'kind' => 'post']], Database::query('SELECT status, kind FROM items ORDER BY id'));
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    /**
     * Each change of an existing table, on each database; on SQLite, changing a column and dropping
     * an indexed column need the table rebuilt, which is not supported yet
     * @return array<string, array{string, string}>
     */
    public static function tableChanges(): array
    {
        $changes = [
            'add one column', 'add two columns', 'add a column with an index', 'modify a column',
            'rename a column', 'drop a column', 'drop an indexed column', 'add an index', 'drop an index',
            'rename and drop columns',
        ];

        $cases = [];

        foreach (array_keys(self::databases()) as $driver) {
            foreach ($changes as $change) {
                if ($driver === 'sqlite' && in_array($change, ['modify a column', 'drop an indexed column'], true)) {
                    continue;
                }

                $cases[$driver . ': ' . $change] = [$driver, $change];
            }
        }

        return $cases;
    }

    public function testPgsqlCommentsARenamedColumn(): void
    {
        $this->useDatabase('pgsql');
        $this->dropQuotedTables('pgsql', ['items']);

        try {
            Database::execute('CREATE TABLE items (body TEXT)');

            $table = (new TableFactory())->get('items');
            $table->renameColumn('body', 'content');
            $table->comment('The text');
            unset($table);

            $this->assertSame([['comment' => 'The text']], Database::query("SELECT col_description('items'::regclass, 1) AS comment"));
        } finally {
            $this->dropQuotedTables('pgsql', ['items']);
        }
    }

    public function testPgsqlModifyKeepsTheDefault(): void
    {
        $this->useDatabase('pgsql');
        $this->dropQuotedTables('pgsql', ['items']);

        try {
            Database::execute('CREATE TABLE items (id INTEGER, views INTEGER NOT NULL DEFAULT 7)');

            $table = (new TableFactory())->get('items');
            $table->modifyColumn('views', 'bigint');
            unset($table);

            Database::execute('INSERT INTO items (id) VALUES (1)');

            $this->assertSame([['views' => 7]], array_map(fn (array $row): array => ['views' => (int) $row['views']], Database::query('SELECT views FROM items')));
        } finally {
            $this->dropQuotedTables('pgsql', ['items']);
        }
    }

    public function testPgsqlRefusesToMakeAnIdentityColumnNullable(): void
    {
        $this->useDatabase('pgsql');
        $this->dropQuotedTables('pgsql', ['items']);

        try {
            Database::execute('CREATE TABLE items (id INTEGER GENERATED BY DEFAULT AS IDENTITY, name VARCHAR(50))');

            try {
                $table = (new TableFactory())->get('items');
                $table->modifyColumn('id', 'integer')->nullable();
                unset($table);
                $this->fail('PostgreSQL should refuse a nullable identity column');
            } catch (DatabaseException) {
            }

            // nothing changed: the id is still generated
            $this->assertTrue(Database::execute("INSERT INTO items (name) VALUES ('a')"));
        } finally {
            $this->dropQuotedTables('pgsql', ['items']);
        }
    }

    /**
     * MySQL's MODIFY keeps an auto-increment column only with autoIncrement(); PostgreSQL never drops it
     * @return array<string, array{string, bool, bool}>
     */
    public static function autoIncrementModifications(): array
    {
        return [
            'mysql with autoIncrement' => ['mysql', true, true],
            'mysql without it' => ['mysql', false, false],
            'pgsql with autoIncrement' => ['pgsql', true, true],
            'pgsql without it' => ['pgsql', false, true],
        ];
    }

    #[DataProvider('autoIncrementModifications')]
    public function testModifyAnAutoIncrementColumn(string $driver, bool $autoIncrement, bool $stillGenerated): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $tableFactory = new TableFactory();

            $table = $tableFactory->create('items');
            $table->addColumn('id', 'integer')->autoIncrement();
            $table->addColumn('name', 'varchar', 50);
            unset($table);

            $table = $tableFactory->get('items');
            $table->modifyColumn('id', 'bigint');

            if ($autoIncrement) {
                $table->autoIncrement();
            }

            unset($table);

            if ($stillGenerated) {
                $this->assertTrue(Database::execute("INSERT INTO items (name) VALUES ('a')"), 'the id is still generated');
            } else {
                $this->expectException(DatabaseException::class);
                Database::execute("INSERT INTO items (name) VALUES ('a')");
            }
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    public function testMysqlKeepsAnIndexWhenItsReplacementFails(): void
    {
        $this->useDatabase('mysql');
        $this->dropQuotedTables('mysql', ['items']);

        try {
            Database::execute('CREATE TABLE items (name VARCHAR(20), KEY items_name_index (name))');
            Database::execute("INSERT INTO items (name) VALUES ('a'), ('a')");

            try {
                $table = (new TableFactory())->get('items');
                $table->dropIndex('items_name_index');
                $table->addIndex('name', Key::UNIQUE);
                unset($table);
                $this->fail('A unique index over duplicates cannot be built');
            } catch (DatabaseException $e) {
                $this->assertStringContainsString('Duplicate entry', $e->getMessage());
            }

            $this->assertTrue($this->indexNameIsTaken('items_name_index', 'name'));
        } finally {
            $this->dropQuotedTables('mysql', ['items']);
        }
    }

    public function testMysqlReplacesTheIndexOfAForeignKeyColumn(): void
    {
        $this->useDatabase('mysql');
        $this->dropQuotedTables('mysql', ['items', 'parents']);

        try {
            Database::execute('CREATE TABLE parents (id INTEGER PRIMARY KEY)');
            Database::execute('CREATE TABLE items (parent_id INTEGER, KEY old_index (parent_id), FOREIGN KEY (parent_id) REFERENCES parents (id))');

            $table = (new TableFactory())->get('items');
            $table->dropIndex('old_index');
            $table->addIndex('parent_id', Key::INDEX, 'new_index');
            unset($table);

            $this->assertTrue($this->indexNameIsTaken('new_index', 'parent_id'));
            $this->assertFalse($this->indexNameIsTaken('old_index', 'parent_id'));
        } finally {
            $this->dropQuotedTables('mysql', ['items', 'parents']);
        }
    }

    /**
     * MySQL would keep the index over the other column, or refuse the drop when rows share it
     */
    #[DataProvider('rowsOfACompositeIndex')]
    public function testMysqlDropsACompositeIndexWithItsColumn(string $rows): void
    {
        $this->useDatabase('mysql');
        $this->dropQuotedTables('mysql', ['items']);

        try {
            Database::execute('CREATE TABLE items (post INTEGER, user INTEGER, title VARCHAR(20), UNIQUE KEY items_both (post, user), KEY items_title (title))');
            Database::execute('INSERT INTO items (post, user, title) VALUES ' . $rows);

            $table = (new TableFactory())->get('items');
            $table->dropColumn('user');
            unset($table);

            $this->assertSame(['post', 'title'], Database::fetchColumns('items'));
            $this->assertFalse($this->indexNameIsTaken('items_both', 'post'));
            $this->assertTrue($this->indexNameIsTaken('items_title', 'title'), 'the other index stays');
        } finally {
            $this->dropQuotedTables('mysql', ['items']);
        }
    }

    public static function rowsOfACompositeIndex(): array
    {
        return [
            'rows with different posts' => ["(1, 1, 'a'), (2, 1, 'b')"],
            'rows with the same post' => ["(1, 1, 'a'), (1, 2, 'b')"],
        ];
    }

    public function testMysqlRefusesToDropTheIndexAForeignKeyNeeds(): void
    {
        $this->useDatabase('mysql');
        $this->dropQuotedTables('mysql', ['items', 'parents']);

        try {
            Database::execute('CREATE TABLE parents (id INTEGER PRIMARY KEY)');
            Database::execute('CREATE TABLE items (post INTEGER, user INTEGER, UNIQUE KEY items_both (post, user), FOREIGN KEY (post) REFERENCES parents (id))');

            try {
                $table = (new TableFactory())->get('items');
                $table->dropColumn('user');
                unset($table);
                $this->fail('The foreign key needs the index');
            } catch (DatabaseException $e) {
                $this->assertStringContainsString('needed in a foreign key constraint', $e->getMessage());
            }

            $this->assertSame(['post', 'user'], Database::fetchColumns('items'));
        } finally {
            $this->dropQuotedTables('mysql', ['items', 'parents']);
        }
    }

    public function testMysqlDropsTheIndexAForeignKeyNeedsWhenAnotherOneTakesOver(): void
    {
        $this->useDatabase('mysql');
        $this->dropQuotedTables('mysql', ['items', 'parents']);

        try {
            Database::execute('CREATE TABLE parents (id INTEGER PRIMARY KEY)');
            Database::execute('CREATE TABLE items (post INTEGER, user INTEGER, UNIQUE KEY items_both (post, user), FOREIGN KEY (post) REFERENCES parents (id))');

            $table = (new TableFactory())->get('items');
            $table->dropColumn('user');
            $table->addIndex('post', Key::INDEX);
            unset($table);

            $this->assertSame(['post'], Database::fetchColumns('items'));
            $this->assertFalse($this->indexNameIsTaken('items_both', 'post'));
            $this->assertTrue($this->indexNameIsTaken('items_post_index', 'post'));
        } finally {
            $this->dropQuotedTables('mysql', ['items', 'parents']);
        }
    }

    #[DataProvider('databases')]
    public function testCompositeUniqueIndexInANewTable(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $table = (new TableFactory())->create('items');
            $table->addColumn('post_id', 'integer');
            $table->addColumn('user_id', 'integer');
            $table->addIndex(['post_id', 'user_id'], Key::UNIQUE);
            unset($table);

            $this->assertTrue(Database::execute('INSERT INTO items (post_id, user_id) VALUES (1, 1)'));
            $this->assertTrue(Database::execute('INSERT INTO items (post_id, user_id) VALUES (1, 2)'), 'the same post with another user');
            $this->assertTrue(Database::execute('INSERT INTO items (post_id, user_id) VALUES (2, 1)'), 'the same user on another post');

            try {
                Database::execute('INSERT INTO items (post_id, user_id) VALUES (1, 1)');
                $this->fail('The same post and user twice');
            } catch (DatabaseException) {
            }

            $table = (new TableFactory())->get('items');
            $table->dropIndex('items_post_id_user_id_unique');
            unset($table);

            $this->assertTrue(Database::execute('INSERT INTO items (post_id, user_id) VALUES (1, 1)'), 'the index is dropped by its name');
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    #[DataProvider('databases')]
    public function testCompositeIndexInAChangedTable(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            Database::execute('CREATE TABLE items (post_id INTEGER, user_id INTEGER)');

            $table = (new TableFactory())->get('items');
            $table->addIndex(['post_id', 'user_id'], Key::INDEX);
            unset($table);

            $this->assertTrue($this->indexNameIsTaken('items_post_id_user_id_index', 'post_id'));

            $table = (new TableFactory())->get('items');
            $table->dropIndex('items_post_id_user_id_index');
            unset($table);

            $this->assertFalse($this->indexNameIsTaken('items_post_id_user_id_index', 'post_id'));
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    #[DataProvider('databases')]
    public function testDroppingAColumnDropsItsCompositeIndex(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $table = (new TableFactory())->create('items');
            $table->addColumn('post_id', 'integer');
            $table->addColumn('user_id', 'integer');
            $table->addColumn('title', 'varchar', 20)->index();
            $table->addIndex(['post_id', 'user_id'], Key::UNIQUE);
            unset($table);

            Database::execute("INSERT INTO items (post_id, user_id, title) VALUES (1, 1, 'a'), (1, 2, 'b')");

            $table = (new TableFactory())->get('items');
            $table->dropColumn('user_id');
            unset($table);

            $this->assertSame(['post_id', 'title'], Database::fetchColumns('items'));
            $this->assertTrue(Database::execute("INSERT INTO items (post_id, title) VALUES (1, 'c')"), 'no unique key is left on post_id');
            $this->assertFalse($this->indexNameIsTaken('items_post_id_user_id_unique', 'post_id'));
            $this->assertTrue($this->indexNameIsTaken('items_title_index', 'title'), 'the other index stays');
        } finally {
            $this->dropQuotedTables($driver, ['items']);
        }
    }

    #[DataProvider('databasesWithSchemaTransactions')]
    public function testDropIndexRefusesAnIndexOfAnotherTable(string $driver): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items', 'others']);

        try {
            Database::execute('CREATE TABLE items (slug VARCHAR(20))');
            Database::execute('CREATE TABLE others (slug VARCHAR(20))');
            Database::execute('CREATE UNIQUE INDEX items_slug ON items (slug)');

            try {
                $table = (new TableFactory())->get('others');
                $table->addColumn('title', 'varchar', 255)->nullable();
                $table->dropIndex('items_slug');
                unset($table);
                $this->fail('The index belongs to another table');
            } catch (DatabaseException $e) {
                $this->assertStringContainsString('`items_slug` not found', $e->getMessage());
            }

            $this->assertTrue($this->indexNameIsTaken('items_slug', 'slug'), 'the index is kept');
            $this->assertSame(['slug'], Database::fetchColumns('others'), 'nothing ran');
        } finally {
            $this->dropQuotedTables($driver, ['items', 'others']);
        }
    }

    public function testSqliteDropsAnIndexNamedInAnyCase(): void
    {
        $this->useDatabase('sqlite');
        $this->dropQuotedTables('sqlite', ['items']);

        try {
            Database::execute('CREATE TABLE items (slug VARCHAR(20))');
            Database::execute('CREATE INDEX items_slug ON items (slug)');

            $table = (new TableFactory())->get('ITEMS');
            $table->dropIndex('Items_Slug');
            unset($table);

            $this->assertFalse($this->indexNameIsTaken('items_slug', 'slug'));
        } finally {
            $this->dropQuotedTables('sqlite', ['items']);
        }
    }

    #[DataProvider('tableChanges')]
    public function testChangeAnExistingTable(string $driver, string $change): void
    {
        $this->useDatabase($driver);
        $this->dropQuotedTables($driver, ['items']);

        try {
            $tableFactory = new TableFactory();

            $table = $tableFactory->create('items');
            $table->addColumn('id', 'integer')->primary()->autoIncrement();
            $table->addColumn('name', 'varchar', 100)->index();
            $table->addColumn('views', 'integer')->default(0);
            // a Table runs its statements when it is destroyed, as at the end of a migration
            unset($table);

            Database::execute("INSERT INTO items (name, views) VALUES ('first', 5)");

            $table = $tableFactory->get('items');

            match ($change) {
                'add one column' => $table->addColumn('slug', 'varchar', 255)->nullable(),
                'add two columns' => [$table->addColumn('slug', 'varchar', 255)->nullable(), $table->addColumn('summary', 'text')->nullable()],
                'add a column with an index' => $table->addColumn('slug', 'varchar', 255)->nullable()->index(),
                'modify a column' => $table->modifyColumn('name', 'varchar', 500),
                'rename a column' => $table->renameColumn('name', 'title'),
                'drop a column' => $table->dropColumn('views'),
                'drop an indexed column' => $table->dropColumn('name'),
                'add an index' => $table->addIndex('views', Key::INDEX),
                'drop an index' => $table->dropIndex('items_name_index'),
                'rename and drop columns' => [$table->renameColumn('name', 'title'), $table->dropColumn('views')],
            };

            unset($table);

            $this->assertCount(1, Database::query('SELECT * FROM items'), 'the row is kept');

            $columns = Database::fetchColumns('items');

            match ($change) {
                'add one column', 'add a column with an index' => $this->assertSame(['id', 'name', 'views', 'slug'], $columns),
                'add two columns' => $this->assertSame(['id', 'name', 'views', 'slug', 'summary'], $columns),
                // a name longer than the old 100 characters fits now
                'modify a column' => $this->assertTrue(Database::execute("INSERT INTO items (name, views) VALUES ('" . str_repeat('x', 300) . "', 0)")),
                'rename a column' => $this->assertSame([['title' => 'first']], Database::query('SELECT title FROM items')),
                'drop a column' => $this->assertSame(['id', 'name'], $columns),
                'drop an indexed column' => $this->assertSame(['id', 'views'], $columns),
                'add an index' => $this->assertTrue($this->indexNameIsTaken('items_views_index', 'views')),
                'drop an index' => $this->assertFalse($this->indexNameIsTaken('items_name_index', 'name')),
                'rename and drop columns' => $this->assertSame(['id', 'title'], $columns),
            };

            if ($change === 'add a column with an index') {
                $this->assertTrue($this->indexNameIsTaken('items_slug_index', 'slug'));
            }
        } finally {
            $this->dropQuotedTables($driver, ['items']);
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
            if (getenv('QUANTUM_TEST_DATABASES') !== '1') {
                $this->markTestSkipped('Set QUANTUM_TEST_DATABASES=1 to run the ' . $driver . ' case: it drops tables of the local `quantum` database');
            }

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
     * Tells whether an index of the items table has the name: creating another one with it fails
     */
    private function indexNameIsTaken(string $index, string $column): bool
    {
        try {
            Database::execute('CREATE INDEX ' . $index . ' ON items (' . $column . ')');
        } catch (DatabaseException) {
            return true;
        }

        return false;
    }

    /**
     * Drops tables by their exact names, quoted the way the driver quotes names
     * @param array<int, string> $tables
     */
    private function dropQuotedTables(string $driver, array $tables): void
    {
        $quote = $driver === 'pgsql' ? '"' : '`';

        foreach ($tables as $table) {
            Database::execute('DROP TABLE IF EXISTS ' . $quote . $table . $quote);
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
