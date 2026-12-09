<?php

namespace Quantum\Tests\Unit\Database\Schema;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use Quantum\Database\Schemas\Dialects\SqliteDialect;
use Quantum\Database\Schemas\Dialects\MysqlDialect;
use Quantum\Database\Schemas\Dialects\PgsqlDialect;
use Quantum\Database\Exceptions\DatabaseException;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Database\Enums\TableAction;
use Quantum\Database\Schemas\Column;
use Quantum\Database\Schemas\Table;
use Quantum\Database\Enums\Type;
use Quantum\Database\Enums\Key;
use PHPUnit\Framework\TestCase;
use TypeError;
use Mockery;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class TableTest extends TestCase
{
    public function setUp(): void
    {
        $db = Mockery::mock('overload:Quantum\Database\Database');

        $db->shouldReceive('execute')->andReturn(true);

        $db->shouldReceive('inTransaction')->andReturn(false);

        $db->shouldReceive('transaction')->andReturnUsing(fn (callable $callback) => $callback());

        // an index to drop is found on its table
        $db->shouldReceive('query')->andReturn([['found' => 1]]);
    }

    public function testSetActionAndGetQuery(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::RENAME, ['newName' => 'general']);

        $expectedSql = 'RENAME TABLE `test` TO `general`;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testGetSqlIsEmptyWhenNoActionIsSet(): void
    {
        $this->assertSame('', (new Table('test'))->getSql());
    }

    public function testSetActionRejectsTheActionAsNumber(): void
    {
        $this->expectException(TypeError::class);

        (new Table('test'))->setAction(2);
    }

    public function testTableConstructor(): void
    {
        $this->assertInstanceOf(Table::class, new Table('test'));
    }

    public function testAddColumn(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT, 11);

        $expectedSql = 'CREATE TABLE `test` (`id` INT(11) NOT NULL);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAddColumnAcceptsAnySqlTypeAsText(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', 'bigint', 20)->primary()->autoIncrement();
        $table->addColumn('code', 'integer');
        $table->addColumn('body', 'mediumtext');

        $expectedSql = 'CREATE TABLE `test` (`id` BIGINT(20) NOT NULL AUTO_INCREMENT, `code` INTEGER NOT NULL, `body` MEDIUMTEXT NOT NULL, PRIMARY KEY (`id`));';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testModifyColumnAcceptsTheTypeAsText(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('name', 'varchar', 50);

        $expectedSql = 'ALTER TABLE `test` MODIFY COLUMN `name` VARCHAR(50) NOT NULL;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAutoIncrementColumnOnSqlite(): void
    {
        $table = new Table('test', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT, 11)->autoIncrement();
        $table->addColumn('name', Type::VARCHAR, 255);

        $expectedSql = 'CREATE TABLE `test` (`id` INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT, `name` VARCHAR(255) NOT NULL);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAutoIncrementColumnOnSqliteDropsSizeAndAttribute(): void
    {
        $table = new Table('test', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', 'bigint', 20)->primary()->autoIncrement()->attribute(Column::ATTR_UNSIGNED);

        $expectedSql = 'CREATE TABLE `test` (`id` INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testCommentAndAfterAreLeftOutOnSqlite(): void
    {
        $table = new Table('test', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('name', Type::VARCHAR, 255)->comment('The user name')->after('id');

        $this->assertEquals('CREATE TABLE `test` (`name` VARCHAR(255) NOT NULL);', $table->getSql());
    }

    #[DataProvider('keysWithoutIndexProvider')]
    public function testKeyWithoutIndexOnTheDatabaseThrowsOnCreate(string $dialectClass, Key $key): void
    {
        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessage('The method `' . $key->value . '` is not supported for `' . $dialectClass . '`.');

        $table = new Table('test', new $dialectClass());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('body', Type::TEXT)->{$key->value}();

        unset($table);
    }

    #[DataProvider('keysWithoutIndexProvider')]
    public function testKeyWithoutIndexOnTheDatabaseThrowsOnAlter(string $dialectClass, Key $key): void
    {
        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessage('The method `' . $key->value . '` is not supported for `' . $dialectClass . '`.');

        $table = new Table('test', new $dialectClass());
        $table->setAction(TableAction::ALTER);
        $table->addIndex('body', $key);

        unset($table);
    }

    public static function keysWithoutIndexProvider(): array
    {
        return [
            'fulltext on sqlite' => [SqliteDialect::class, Key::FULLTEXT],
            'spatial on sqlite' => [SqliteDialect::class, Key::SPATIAL],
            'fulltext on pgsql' => [PgsqlDialect::class, Key::FULLTEXT],
            'spatial on pgsql' => [PgsqlDialect::class, Key::SPATIAL],
        ];
    }

    public function testNamedIndexOnAnAutoIncrementColumnOnSqlite(): void
    {
        $table = new Table('test', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT, 11)->autoIncrement()->index('idx_id');

        $expectedSql = 'CREATE TABLE `test` (`id` INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT); '
            . 'CREATE INDEX `idx_id` ON `test` (`id`);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAttributeIsLeftOutOnSqlite(): void
    {
        $table = new Table('test', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('views', Type::INT, 11)->attribute(Column::ATTR_UNSIGNED)->default(0);

        $this->assertEquals('CREATE TABLE `test` (`views` INT(11) NOT NULL DEFAULT \'0\');', $table->getSql());
    }

    public function testRenameTableOnSqlite(): void
    {
        $table = new Table('test', new SqliteDialect());
        $table->setAction(TableAction::RENAME, ['newName' => 'general']);

        $this->assertEquals('ALTER TABLE `test` RENAME TO `general`;', $table->getSql());
    }

    public function testCreateTableOnPgsql(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', 'integer', 11)->primary()->autoIncrement();
        $table->addColumn('user_uuid', Type::CHAR, 36)->index();
        $table->addColumn('slug', Type::VARCHAR, 255)->unique()->comment('The URL part, it\'s unique');
        $table->addColumn('views', Type::INT, 11)->attribute(Column::ATTR_UNSIGNED)->default(0);
        $table->addColumn('content', Type::TEXT)->nullable();
        $table->addColumn('created_at', Type::TIMESTAMP)->default('CURRENT_TIMESTAMP', false);

        $expectedSql = 'CREATE TABLE "posts" ("id" INTEGER NOT NULL GENERATED BY DEFAULT AS IDENTITY, '
            . '"user_uuid" CHAR(36) NOT NULL, "slug" VARCHAR(255) NOT NULL, "views" INT NOT NULL DEFAULT \'0\', '
            . '"content" TEXT NULL, "created_at" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY ("id")); '
            . 'CREATE INDEX "posts_user_uuid_index" ON "posts" ("user_uuid"); '
            . 'CREATE UNIQUE INDEX "posts_slug_unique" ON "posts" ("slug"); '
            . 'COMMENT ON COLUMN "posts"."slug" IS \'The URL part, it\'\'s unique\';';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testMysqlOnlyTypesOnPgsql(): void
    {
        $table = new Table('test', new PgsqlDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', 'bigint', 20)->attribute(Column::ATTR_UNSIGNED);
        $table->addColumn('active', Type::TINYINT, 1);
        $table->addColumn('price', Type::DOUBLE);
        $table->addColumn('photo', Type::BLOB);
        $table->addColumn('hash', Type::BINARY, 16);
        $table->addColumn('published_at', Type::DATETIME);

        $expectedSql = 'CREATE TABLE "test" ("id" BIGINT NOT NULL, "active" SMALLINT NOT NULL, '
            . '"price" DOUBLE PRECISION NOT NULL, "photo" BYTEA NOT NULL, "hash" BYTEA NOT NULL, '
            . '"published_at" TIMESTAMP NOT NULL);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testMoreMysqlOnlyTypesOnPgsql(): void
    {
        $table = new Table('test', new PgsqlDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('price', Type::DOUBLE, '10,2');
        $table->addColumn('ratio', Type::FLOAT, '10,2');
        $table->addColumn('rank', 'mediumint', 8);
        $table->addColumn('intro', 'tinytext');
        $table->addColumn('body', 'mediumtext');
        $table->addColumn('archive', 'longtext');

        $expectedSql = 'CREATE TABLE "test" ("price" DOUBLE PRECISION NOT NULL, "ratio" FLOAT NOT NULL, '
            . '"rank" INTEGER NOT NULL, "intro" TEXT NOT NULL, "body" TEXT NOT NULL, "archive" TEXT NOT NULL);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    #[DataProvider('typeNamesProvider')]
    public function testEveryTypeName(string $dialect, string $expectedSql): void
    {
        $table = new Table('types', new $dialect());
        $table->setAction(TableAction::CREATE);

        foreach (self::TYPE_NAMES as [$type, $size]) {
            $table->addColumn('c_' . $type, $type, $size);
        }

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function typeNamesProvider(): array
    {
        return [
            'mysql' => [MysqlDialect::class, 'CREATE TABLE `types` (`c_tinyint` TINYINT(1) NOT NULL, `c_smallint` SMALLINT(6) NOT NULL, '
                . '`c_mediumint` MEDIUMINT(8) NOT NULL, `c_int` INT(11) NOT NULL, `c_bigint` BIGINT(20) NOT NULL, '
                . '`c_decimal` DECIMAL(10,2) NOT NULL, `c_float` FLOAT NOT NULL, `c_double` DOUBLE NOT NULL, `c_bool` BOOL NOT NULL, '
                . '`c_char` CHAR(36) NOT NULL, `c_varchar` VARCHAR(255) NOT NULL, `c_tinytext` TINYTEXT NOT NULL, `c_text` TEXT NOT NULL, '
                . '`c_mediumtext` MEDIUMTEXT NOT NULL, `c_longtext` LONGTEXT NOT NULL, `c_binary` BINARY(16) NOT NULL, '
                . '`c_varbinary` VARBINARY(255) NOT NULL, `c_blob` BLOB NOT NULL, `c_date` DATE NOT NULL, `c_time` TIME NOT NULL, '
                . '`c_datetime` DATETIME NOT NULL, `c_timestamp` TIMESTAMP NOT NULL, `c_year` YEAR NOT NULL, `c_json` JSON NOT NULL, '
                . "`c_enum` ENUM('a', 'b') NOT NULL, `c_geometry` GEOMETRY NOT NULL, `c_integer` INTEGER(11) NOT NULL, `c_jsonb` JSONB NOT NULL);"],
            'sqlite' => [SqliteDialect::class, 'CREATE TABLE `types` (`c_tinyint` TINYINT(1) NOT NULL, `c_smallint` SMALLINT(6) NOT NULL, '
                . '`c_mediumint` MEDIUMINT(8) NOT NULL, `c_int` INT(11) NOT NULL, `c_bigint` BIGINT(20) NOT NULL, '
                . '`c_decimal` DECIMAL(10,2) NOT NULL, `c_float` FLOAT NOT NULL, `c_double` DOUBLE NOT NULL, `c_bool` BOOL NOT NULL, '
                . '`c_char` CHAR(36) NOT NULL, `c_varchar` VARCHAR(255) NOT NULL, `c_tinytext` TINYTEXT NOT NULL, `c_text` TEXT NOT NULL, '
                . '`c_mediumtext` MEDIUMTEXT NOT NULL, `c_longtext` LONGTEXT NOT NULL, `c_binary` BLOB NOT NULL, '
                . '`c_varbinary` BLOB NOT NULL, `c_blob` BLOB NOT NULL, `c_date` DATE NOT NULL, `c_time` TIME NOT NULL, '
                . '`c_datetime` DATETIME NOT NULL, `c_timestamp` TIMESTAMP NOT NULL, `c_year` YEAR NOT NULL, `c_json` TEXT NOT NULL, '
                . "`c_enum` VARCHAR(255) NOT NULL CONSTRAINT `enum_c_enum` CHECK (`c_enum` IN ('a', 'b')), `c_geometry` GEOMETRY NOT NULL, `c_integer` INTEGER(11) NOT NULL, `c_jsonb` JSONB NOT NULL);"],
            'pgsql' => [PgsqlDialect::class, 'CREATE TABLE "types" ("c_tinyint" SMALLINT NOT NULL, "c_smallint" SMALLINT NOT NULL, '
                . '"c_mediumint" INTEGER NOT NULL, "c_int" INT NOT NULL, "c_bigint" BIGINT NOT NULL, '
                . '"c_decimal" DECIMAL(10,2) NOT NULL, "c_float" FLOAT NOT NULL, "c_double" DOUBLE PRECISION NOT NULL, "c_bool" BOOLEAN NOT NULL, '
                . '"c_char" CHAR(36) NOT NULL, "c_varchar" VARCHAR(255) NOT NULL, "c_tinytext" TEXT NOT NULL, "c_text" TEXT NOT NULL, '
                . '"c_mediumtext" TEXT NOT NULL, "c_longtext" TEXT NOT NULL, "c_binary" BYTEA NOT NULL, '
                . '"c_varbinary" BYTEA NOT NULL, "c_blob" BYTEA NOT NULL, "c_date" DATE NOT NULL, "c_time" TIME NOT NULL, '
                . '"c_datetime" TIMESTAMP NOT NULL, "c_timestamp" TIMESTAMP NOT NULL, "c_year" SMALLINT NOT NULL, "c_json" JSON NOT NULL, '
                . "\"c_enum\" VARCHAR(255) NOT NULL CONSTRAINT \"enum_c_enum\" CHECK (\"c_enum\" IN ('a', 'b')), \"c_geometry\" GEOMETRY NOT NULL, \"c_integer\" INTEGER NOT NULL, \"c_jsonb\" JSONB NOT NULL);"],
        ];
    }

    /**
     * Every supported type name with a size where it takes one, then two names that are not supported
     */
    private const TYPE_NAMES = [
        ['tinyint', 1], ['smallint', 6], ['mediumint', 8], ['int', 11], ['bigint', 20],
        ['decimal', '10,2'], ['float', null], ['double', null], ['bool', null],
        ['char', 36], ['varchar', 255], ['tinytext', null], ['text', null], ['mediumtext', null], ['longtext', null],
        ['binary', 16], ['varbinary', 255], ['blob', null],
        ['date', null], ['time', null], ['datetime', null], ['timestamp', null], ['year', null],
        ['json', null], ['enum', ['a', 'b']], ['geometry', null],
        ['integer', 11], ['jsonb', null],
    ];

    public function testDatetimeKeepsItsPrecisionOnPgsql(): void
    {
        $table = new Table('test', new PgsqlDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('seconds', Type::DATETIME, 0);
        $table->addColumn('milliseconds', Type::DATETIME, 3);
        $table->addColumn('default', Type::DATETIME);

        $expectedSql = 'CREATE TABLE "test" ("seconds" TIMESTAMP(0) NOT NULL, "milliseconds" TIMESTAMP(3) NOT NULL, '
            . '"default" TIMESTAMP NOT NULL);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testBooleanTakesNoSizeOnPgsql(): void
    {
        $table = new Table('test', new PgsqlDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('active', Type::BOOL, 1);

        $this->assertEquals('CREATE TABLE "test" ("active" BOOLEAN NOT NULL);', $table->getSql());
    }

    #[DataProvider('enumColumnProvider')]
    public function testEnumIsAVarcharWithACheck(string $dialect, string $expectedSql): void
    {
        $table = new Table('posts', new $dialect());
        $table->setAction(TableAction::ALTER);
        $table->addColumn('status', Type::ENUM, ['draft', "it's"])->default('draft');

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function enumColumnProvider(): array
    {
        return [
            'sqlite' => [SqliteDialect::class, "ALTER TABLE `posts` ADD COLUMN `status` VARCHAR(255) NOT NULL DEFAULT 'draft' CONSTRAINT `enum_status` CHECK (`status` IN ('draft', 'it''s'));"],
            'pgsql' => [PgsqlDialect::class, "ALTER TABLE \"posts\" ADD COLUMN \"status\" VARCHAR(255) NOT NULL DEFAULT 'draft' CONSTRAINT \"enum_status\" CHECK (\"status\" IN ('draft', 'it''s'));"],
        ];
    }

    #[DataProvider('enumWithoutValuesProvider')]
    public function testEnumWithoutValuesThrows(string $dialect, mixed $values): void
    {
        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessage('enum without values');

        $table = new Table('posts', new $dialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('status', Type::ENUM, $values);

        unset($table);
    }

    public static function enumWithoutValuesProvider(): array
    {
        return [
            'sqlite, none' => [SqliteDialect::class, null],
            'sqlite, empty' => [SqliteDialect::class, []],
            'pgsql, none' => [PgsqlDialect::class, null],
            'pgsql, empty' => [PgsqlDialect::class, []],
        ];
    }

    #[DataProvider('columnNamedInTheSameChangeProvider')]
    public function testModifyingAColumnNamedInTheSameChangeThrowsOnPgsql(string $way): void
    {
        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessage('modifyColumn() on a column renamed or added in the same change');

        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);

        match ($way) {
            'renamed' => $table->renameColumn('status', 'state'),
            'added' => $table->addColumn('state', Type::VARCHAR, 20),
        };

        $table->modifyColumn('State', Type::VARCHAR, 50);

        unset($table);
    }

    public static function columnNamedInTheSameChangeProvider(): array
    {
        return [
            'renamed' => ['renamed'],
            'added' => ['added'],
        ];
    }

    public function testRenameTableOnPgsql(): void
    {
        $table = new Table('test', new PgsqlDialect());
        $table->setAction(TableAction::RENAME, ['newName' => 'general']);

        $this->assertEquals('ALTER TABLE "test" RENAME TO "general";', $table->getSql());
    }

    public function testDropTableOnPgsql(): void
    {
        $table = new Table('test', new PgsqlDialect());
        $table->setAction(TableAction::DROP);

        $this->assertEquals('DROP TABLE "test"', $table->getSql());
    }

    public function testGetSqlGivesTheSameSqlEveryTime(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT, 11)->primary();
        $table->addColumn('email', Type::VARCHAR, 255)->unique();

        $this->assertSame($table->getSql(), $table->getSql());
    }

    public function testIndexesOnSqliteAreSeparateStatements(): void
    {
        $table = new Table('posts', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT, 11)->autoIncrement();
        $table->addColumn('user_uuid', Type::VARCHAR, 36)->index();
        $table->addColumn('slug', Type::VARCHAR, 255)->unique();
        $table->addColumn('title', Type::VARCHAR, 255)->index('idx_title');

        $expectedSql = 'CREATE TABLE `posts` (`id` INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT, '
            . '`user_uuid` VARCHAR(36) NOT NULL, `slug` VARCHAR(255) NOT NULL, `title` VARCHAR(255) NOT NULL); '
            . 'CREATE INDEX `posts_user_uuid_index` ON `posts` (`user_uuid`); '
            . 'CREATE INDEX `idx_title` ON `posts` (`title`); '
            . 'CREATE UNIQUE INDEX `posts_slug_unique` ON `posts` (`slug`);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAddColumnWithAttributes(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT, 11)->autoIncrement()->attribute(Column::ATTR_UNSIGNED);

        $expectedSql = 'CREATE TABLE `test` (`id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`));';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAddColumnWithIndexs(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('profile_id', Type::INT, 11)->index();
        $table->addColumn('username', Type::INT, 11)->unique();
        $table->addColumn('email', Type::INT, 11)->unique();

        $expectedSql = 'CREATE TABLE `test` (`profile_id` INT(11) NOT NULL, `username` INT(11) NOT NULL, `email` INT(11) NOT NULL, INDEX `test_profile_id_index` (`profile_id`), UNIQUE `test_username_unique` (`username`), UNIQUE `test_email_unique` (`email`));';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testModifyColumn(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('name', Type::VARCHAR, 50);

        $expectedSql = 'ALTER TABLE `test` MODIFY COLUMN `name` VARCHAR(50) NOT NULL;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testModifyColumnWithAttributes(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('name', Type::VARCHAR, 100)->default('New user')->comment('User nikname');

        $expectedSql = 'ALTER TABLE `test` MODIFY COLUMN `name` VARCHAR(100) NOT NULL DEFAULT \'New user\' COMMENT \'User nikname\';';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAddColumnAndModifyColumn(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->addColumn('surename', Type::VARCHAR, 50);
        $table->modifyColumn('profession', Type::ENUM, ['plumber', 'driver', 'security'])->default('driver');

        $expectedSql = 'ALTER TABLE `test` ADD COLUMN `surename` VARCHAR(50) NOT NULL, MODIFY COLUMN `profession` ENUM(\'plumber\', \'driver\', \'security\') NOT NULL DEFAULT \'driver\';';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testRenameColumn(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->renameColumn('courses', 'lessons');

        $expectedSql = 'ALTER TABLE `test` RENAME COLUMN `courses` TO `lessons`;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testDropColumn(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->dropColumn('courses');

        $expectedSql = 'ALTER TABLE `test` DROP COLUMN `courses`;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAddIndex(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->addIndex('name', Key::INDEX);

        $expectedSql = 'ALTER TABLE `test` ADD INDEX `test_name_index` (`name`);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    #[DataProvider('indexTypeProvider')]
    public function testAddIndexOfEveryKey(Key $key, string $expectedSql): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->addIndex('name', $key, 'idx_name');

        $this->assertEquals($expectedSql, $table->getSql());
    }

    /**
     * @return array<string, array{0: Key, 1: string}>
     */
    public static function indexTypeProvider(): array
    {
        return [
            'primary' => [Key::PRIMARY, 'ALTER TABLE `test` ADD PRIMARY KEY (`name`);'],
            'index' => [Key::INDEX, 'ALTER TABLE `test` ADD INDEX `idx_name` (`name`);'],
            'unique' => [Key::UNIQUE, 'ALTER TABLE `test` ADD UNIQUE `idx_name` (`name`);'],
            'fulltext' => [Key::FULLTEXT, 'ALTER TABLE `test` ADD FULLTEXT `idx_name` (`name`);'],
            'spatial' => [Key::SPATIAL, 'ALTER TABLE `test` ADD SPATIAL `idx_name` (`name`);'],
        ];
    }

    public function testAddIndexRejectsTheIndexTypeAsText(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);

        $this->expectException(TypeError::class);

        $table->addIndex('name', 'unique', 'idx_name');
    }

    public function testAddIndexWithName(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->addIndex('name', Key::UNIQUE, 'idx_name');

        $expectedSql = 'ALTER TABLE `test` ADD UNIQUE `idx_name` (`name`);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testAddingMultipleIndexes(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->addIndex('email', Key::UNIQUE, 'idx_email');
        $table->addIndex('username', Key::INDEX, 'idx_username');

        $expectedSql = 'ALTER TABLE `test` ADD INDEX `idx_username` (`username`), ADD UNIQUE `idx_email` (`email`);';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testDropIndex(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->dropIndex('idx_name');

        $expectedSql = 'ALTER TABLE `test` DROP INDEX `idx_name`;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    #[DataProvider('keyMethodProvider')]
    public function testKeyMethodsAddAKeyOfTheirType(string $method, Key $key, ?string $name): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('title', Type::VARCHAR, 255)->{$method}(...($name === null ? [] : [$name]));

        $index = $table->getIndexes()[0];

        $this->assertSame([$key, ['title'], $name], [$index->getType(), $index->getColumns(), $index->getName()]);
    }

    public static function keyMethodProvider(): array
    {
        return [
            'primary' => ['primary', Key::PRIMARY, null],
            'index' => ['index', Key::INDEX, 'idx_title'],
            'unique' => ['unique', Key::UNIQUE, 'idx_unique_title'],
            'fulltext' => ['fulltext', Key::FULLTEXT, 'idx_fulltext_title'],
            'spatial' => ['spatial', Key::SPATIAL, 'idx_spatial_title'],
        ];
    }

    public function testAutoIncrementMakesThePrimaryKeyOnce(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT, 11)->primary()->autoIncrement();

        $this->assertCount(1, $table->getIndexes());
        $this->assertSame(['id'], $table->getIndexes()[0]->getColumns());
    }

    public function testColumnKeepsSeveralKeys(): void
    {
        $table = new Table('users');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('email', Type::VARCHAR, 255)->unique('idx_email_unique')->index('idx_email');

        $expectedSql = 'CREATE TABLE `users` (`email` VARCHAR(255) NOT NULL, '
            . 'INDEX `idx_email` (`email`), UNIQUE `idx_email_unique` (`email`));';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testGetIndexesGivesTheKeysOfTheColumns(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('post_id', Type::INT, 11)->primary();
        $table->addColumn('tag_id', Type::INT, 11)->primary();
        $table->addColumn('slug', Type::VARCHAR, 255)->unique('idx_slug');
        $table->addColumn('title', Type::VARCHAR, 255)->index();

        $indexes = $table->getIndexes();

        $this->assertCount(3, $indexes);
        $this->assertSame([Key::PRIMARY, ['post_id', 'tag_id'], null], [$indexes[0]->getType(), $indexes[0]->getColumns(), $indexes[0]->getName()]);
        $this->assertSame([Key::UNIQUE, ['slug'], 'idx_slug'], [$indexes[1]->getType(), $indexes[1]->getColumns(), $indexes[1]->getName()]);
        $this->assertSame([Key::INDEX, ['title'], 'test_title_index'], [$indexes[2]->getType(), $indexes[2]->getColumns(), $indexes[2]->getName()]);
    }

    public function testGetIndexesIsEmptyWithoutKeys(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('title', Type::VARCHAR, 255);

        $this->assertSame([], $table->getIndexes());
    }

    #[DataProvider('dialectProvider')]
    public function testDefaultIndexNameIsTheSameOnEveryDatabase(string $dialectClass): void
    {
        $table = new Table('posts', new $dialectClass());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('user_uuid', Type::CHAR, 36)->index();

        $this->assertStringContainsString('posts_user_uuid_index', $table->getSql());
    }

    public static function dialectProvider(): array
    {
        return [
            'mysql' => [MysqlDialect::class],
            'sqlite' => [SqliteDialect::class],
            'pgsql' => [PgsqlDialect::class],
        ];
    }

    public function testLongDefaultIndexNameIsShortenedTo63Bytes(): void
    {
        $table = new Table('customer_subscription_billing_events');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('external_reference_id', Type::VARCHAR, 64)->unique();

        $fullName = 'customer_subscription_billing_events_external_reference_id_unique';
        $name = (string) $table->getIndexes()[0]->getName();

        $this->assertSame(63, strlen($name));
        $this->assertSame(substr($fullName, 0, 54) . '_' . substr(sha1($fullName), 0, 8), $name);
    }

    public function testGivenIndexNameIsKeptAsItIs(): void
    {
        $name = 'a_given_index_name_that_is_longer_than_sixty_three_bytes_on_purpose';

        $table = new Table('test');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('title', Type::VARCHAR, 255)->index($name);

        $this->assertSame($name, $table->getIndexes()[0]->getName());
    }

    #[DataProvider('addIndexInAChangedTableProvider')]
    public function testAddIndexInAChangedTableIsAStatementOfItsOwn(string $dialectClass, string $expectedSql): void
    {
        $table = new Table('posts', new $dialectClass());
        $table->setAction(TableAction::ALTER);
        $table->addIndex('title', Key::UNIQUE);

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function addIndexInAChangedTableProvider(): array
    {
        return [
            'sqlite' => [SqliteDialect::class, 'CREATE UNIQUE INDEX `posts_title_unique` ON `posts` (`title`);'],
            'pgsql' => [PgsqlDialect::class, 'CREATE UNIQUE INDEX "posts_title_unique" ON "posts" ("title");'],
        ];
    }

    #[DataProvider('compositeIndexInAChangedTableProvider')]
    public function testAddIndexOverSeveralColumnsInAChangedTable(string $dialectClass, Key $key, string $expectedSql): void
    {
        $table = new Table('comments', new $dialectClass());
        $table->setAction(TableAction::ALTER);
        $table->addIndex(['post_uuid', 'user_uuid'], $key);

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function compositeIndexInAChangedTableProvider(): array
    {
        return [
            'mysql index' => [MysqlDialect::class, Key::INDEX, 'ALTER TABLE `comments` ADD INDEX `comments_post_uuid_user_uuid_index` (`post_uuid`, `user_uuid`);'],
            'mysql unique' => [MysqlDialect::class, Key::UNIQUE, 'ALTER TABLE `comments` ADD UNIQUE `comments_post_uuid_user_uuid_unique` (`post_uuid`, `user_uuid`);'],
            'sqlite index' => [SqliteDialect::class, Key::INDEX, 'CREATE INDEX `comments_post_uuid_user_uuid_index` ON `comments` (`post_uuid`, `user_uuid`);'],
            'sqlite unique' => [SqliteDialect::class, Key::UNIQUE, 'CREATE UNIQUE INDEX `comments_post_uuid_user_uuid_unique` ON `comments` (`post_uuid`, `user_uuid`);'],
            'pgsql index' => [PgsqlDialect::class, Key::INDEX, 'CREATE INDEX "comments_post_uuid_user_uuid_index" ON "comments" ("post_uuid", "user_uuid");'],
            'pgsql unique' => [PgsqlDialect::class, Key::UNIQUE, 'CREATE UNIQUE INDEX "comments_post_uuid_user_uuid_unique" ON "comments" ("post_uuid", "user_uuid");'],
        ];
    }

    public function testAddIndexOverSeveralColumnsWithName(): void
    {
        $table = new Table('comments');
        $table->setAction(TableAction::ALTER);
        $table->addIndex(['post_uuid', 'user_uuid'], Key::UNIQUE, 'one_comment_per_user');

        $this->assertEquals('ALTER TABLE `comments` ADD UNIQUE `one_comment_per_user` (`post_uuid`, `user_uuid`);', $table->getSql());
    }

    public function testAddIndexKeepsTheOrderOfTheColumns(): void
    {
        $table = new Table('comments');
        $table->setAction(TableAction::ALTER);
        $table->addIndex(['user_uuid', 'post_uuid'], Key::INDEX);

        $this->assertEquals('ALTER TABLE `comments` ADD INDEX `comments_user_uuid_post_uuid_index` (`user_uuid`, `post_uuid`);', $table->getSql());
    }

    public function testAddIndexOverSeveralColumnsTwiceBuildsOneIndex(): void
    {
        $table = new Table('comments');
        $table->setAction(TableAction::ALTER);
        $table->addIndex(['post_uuid', 'user_uuid'], Key::UNIQUE);
        $table->addIndex(['post_uuid', 'user_uuid'], Key::UNIQUE);

        $this->assertCount(1, $table->getIndexes());
    }

    public function testAddIndexReadsOnlyTheOrderOfTheColumns(): void
    {
        $table = new Table('comments');
        $table->setAction(TableAction::ALTER);
        // array_filter() keeps the keys 1 and 2
        $table->addIndex(array_filter(['', 'post_uuid', 'user_uuid']), Key::UNIQUE);
        $table->addIndex(['post_uuid', 'user_uuid'], Key::UNIQUE);

        $this->assertCount(1, $table->getIndexes());
        $this->assertSame(['post_uuid', 'user_uuid'], $table->getIndexes()[0]->getColumns());
    }

    #[DataProvider('invalidColumnListProvider')]
    public function testAddIndexRefusesAnInvalidColumnList(array $columns, Key $key, string $what): void
    {
        $table = new Table('comments');
        $table->setAction(TableAction::ALTER);

        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessage('The method `' . $what . '` is not supported for `' . Table::class . '`.');

        $table->addIndex($columns, $key);
    }

    public static function invalidColumnListProvider(): array
    {
        return [
            'no columns for an index' => [[], Key::INDEX, 'addIndex() without columns'],
            'no columns for the primary key' => [[], Key::PRIMARY, 'addIndex() without columns'],
            'a column twice in an index' => [['post_uuid', 'post_uuid'], Key::UNIQUE, 'addIndex() with a column listed twice'],
            'a column twice in the primary key' => [['post_id', 'tag_id', 'post_id'], Key::PRIMARY, 'addIndex() with a column listed twice'],
        ];
    }

    public function testAddIndexWithAListOfOneColumnIsTheSameAsTheColumnName(): void
    {
        $table = new Table('comments');
        $table->setAction(TableAction::ALTER);
        $table->addIndex(['post_uuid'], Key::INDEX);

        $this->assertEquals('ALTER TABLE `comments` ADD INDEX `comments_post_uuid_index` (`post_uuid`);', $table->getSql());
    }

    #[DataProvider('addIndexInANewTableProvider')]
    public function testAddIndexInANewTable(string $dialectClass, string $expectedSql): void
    {
        $table = new Table('comments', new $dialectClass());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('post_uuid', Type::CHAR, 36);
        $table->addColumn('user_uuid', Type::CHAR, 36);
        $table->addIndex(['post_uuid', 'user_uuid'], Key::UNIQUE);
        $table->addIndex('user_uuid', Key::INDEX);

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function addIndexInANewTableProvider(): array
    {
        return [
            'mysql' => [MysqlDialect::class, 'CREATE TABLE `comments` (`post_uuid` CHAR(36) NOT NULL, `user_uuid` CHAR(36) NOT NULL, '
                . 'INDEX `comments_user_uuid_index` (`user_uuid`), UNIQUE `comments_post_uuid_user_uuid_unique` (`post_uuid`, `user_uuid`));'],
            'sqlite' => [SqliteDialect::class, 'CREATE TABLE `comments` (`post_uuid` CHAR(36) NOT NULL, `user_uuid` CHAR(36) NOT NULL); '
                . 'CREATE INDEX `comments_user_uuid_index` ON `comments` (`user_uuid`); '
                . 'CREATE UNIQUE INDEX `comments_post_uuid_user_uuid_unique` ON `comments` (`post_uuid`, `user_uuid`);'],
            'pgsql' => [PgsqlDialect::class, 'CREATE TABLE "comments" ("post_uuid" CHAR(36) NOT NULL, "user_uuid" CHAR(36) NOT NULL); '
                . 'CREATE INDEX "comments_user_uuid_index" ON "comments" ("user_uuid"); '
                . 'CREATE UNIQUE INDEX "comments_post_uuid_user_uuid_unique" ON "comments" ("post_uuid", "user_uuid");'],
        ];
    }

    public function testAddIndexBuildsAPrimaryKeyOverSeveralColumnsInANewTable(): void
    {
        $table = new Table('post_tags');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('post_id', Type::INT, 11);
        $table->addColumn('tag_id', Type::INT, 11);
        $table->addIndex(['post_id', 'tag_id'], Key::PRIMARY);

        $this->assertEquals('CREATE TABLE `post_tags` (`post_id` INT(11) NOT NULL, `tag_id` INT(11) NOT NULL, PRIMARY KEY (`post_id`, `tag_id`));', $table->getSql());
    }

    #[DataProvider('actionWithoutIndexesProvider')]
    public function testAddIndexIsIgnoredWhenTheTableIsRenamedOrDropped(TableAction $action): void
    {
        $table = new Table('comments');
        $table->setAction($action, ['newName' => 'notes']);
        $table->addIndex(['post_uuid', 'user_uuid'], Key::UNIQUE);

        $this->assertSame([], $table->getIndexes());
    }

    public static function actionWithoutIndexesProvider(): array
    {
        return [
            'rename' => [TableAction::RENAME],
            'drop' => [TableAction::DROP],
        ];
    }

    public function testAddIndexBuildsAPrimaryKeyOverSeveralColumns(): void
    {
        $table = new Table('post_tags');
        $table->setAction(TableAction::ALTER);
        $table->addIndex(['post_id', 'tag_id'], Key::PRIMARY);

        $this->assertEquals('ALTER TABLE `post_tags` ADD PRIMARY KEY (`post_id`, `tag_id`);', $table->getSql());
    }

    public function testNewColumnWithAnIndexOnPgsql(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->addColumn('slug', Type::VARCHAR, 255)->index();

        $this->assertSame([
            'ALTER TABLE "posts" ADD COLUMN "slug" VARCHAR(255) NOT NULL;',
            'CREATE INDEX "posts_slug_index" ON "posts" ("slug");',
        ], $table->getStatements());
    }

    #[DataProvider('dropIndexProvider')]
    public function testDropIndexOnEveryDatabase(string $dialectClass, string $expectedSql): void
    {
        $table = new Table('posts', new $dialectClass());
        $table->setAction(TableAction::ALTER);
        $table->dropIndex('posts_title_unique');

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function dropIndexProvider(): array
    {
        return [
            'mysql' => [MysqlDialect::class, 'ALTER TABLE `posts` DROP INDEX `posts_title_unique`;'],
            'sqlite' => [SqliteDialect::class, 'DROP INDEX `posts_title_unique`;'],
            'pgsql' => [PgsqlDialect::class, 'DROP INDEX "posts_title_unique";'],
        ];
    }

    public function testIndexesAreDroppedBeforeTheTableChanges(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->addColumn('slug', Type::VARCHAR, 255)->unique();
        $table->dropIndex('posts_title_index');

        $this->assertSame([
            'DROP INDEX "posts_title_index";',
            'ALTER TABLE "posts" ADD COLUMN "slug" VARCHAR(255) NOT NULL;',
            'CREATE UNIQUE INDEX "posts_slug_unique" ON "posts" ("slug");',
        ], $table->getStatements());
    }

    public function testMysqlDropsIndexesInTheSameStatement(): void
    {
        $table = new Table('posts');
        $table->setAction(TableAction::ALTER);
        $table->addColumn('slug', Type::VARCHAR, 255)->unique();
        $table->dropIndex('posts_title_index');

        $this->assertSame([
            'ALTER TABLE `posts` DROP INDEX `posts_title_index`, ADD COLUMN `slug` VARCHAR(255) NOT NULL, ADD UNIQUE `posts_slug_unique` (`slug`);',
        ], $table->getStatements());
    }

    public function testModifyColumnOnPgsql(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('title', Type::VARCHAR, 500)->default('none');

        $expectedSql = 'ALTER TABLE "posts" ALTER COLUMN "title" TYPE VARCHAR(500), '
            . 'ALTER COLUMN "title" SET NOT NULL, ALTER COLUMN "title" SET DEFAULT \'none\';';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testModifyColumnOnPgsqlDropsOnlyNotNull(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('views', 'bigint')->nullable();

        $expectedSql = 'ALTER TABLE "posts" ALTER COLUMN "views" TYPE BIGINT, '
            . 'ALTER COLUMN "views" DROP NOT NULL;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testModifyColumnOnPgsqlKeepsTheIdentityWithAutoIncrement(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('id', 'bigint');
        $table->autoIncrement();

        $expectedSql = 'ALTER TABLE "posts" ALTER COLUMN "id" TYPE BIGINT, ALTER COLUMN "id" SET NOT NULL;';

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public function testModifyColumnOnPgsqlWithAnUnquotedDefaultAndAComment(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('created_at', Type::TIMESTAMP)->default('CURRENT_TIMESTAMP', false)->comment('Set on insert');

        $this->assertSame([
            'ALTER TABLE "posts" ALTER COLUMN "created_at" TYPE TIMESTAMP, '
                . 'ALTER COLUMN "created_at" SET NOT NULL, ALTER COLUMN "created_at" SET DEFAULT CURRENT_TIMESTAMP;',
            'COMMENT ON COLUMN "posts"."created_at" IS \'Set on insert\';',
        ], $table->getStatements());
    }

    public function testCommentOnARenamedColumnOnPgsql(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->renameColumn('body', 'content');
        $table->comment('The text');

        $this->assertSame([
            'ALTER TABLE "posts" RENAME COLUMN "body" TO "content";',
            'COMMENT ON COLUMN "posts"."content" IS \'The text\';',
        ], $table->getStatements());
    }

    public function testAddRenameAndDropColumnOnPgsql(): void
    {
        $table = new Table('posts', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->addColumn('slug', Type::VARCHAR, 255);
        $table->addColumn('summary', Type::TEXT)->nullable();
        $table->renameColumn('body', 'content');
        $table->dropColumn('image');

        // PostgreSQL takes RENAME COLUMN only in a statement of its own
        $this->assertSame([
            'ALTER TABLE "posts" ADD COLUMN "slug" VARCHAR(255) NOT NULL, ADD COLUMN "summary" TEXT NULL;',
            'ALTER TABLE "posts" RENAME COLUMN "body" TO "content";',
            'ALTER TABLE "posts" DROP COLUMN "image";',
        ], $table->getStatements());
    }

    #[DataProvider('primaryKeyOnAnExistingTableProvider')]
    public function testPrimaryKeyOnAnExistingTableThrowsOnSqlite(string $way): void
    {
        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessage('a primary key on an existing table');

        $table = new Table('items', new SqliteDialect());
        $table->setAction(TableAction::ALTER);

        match ($way) {
            'addIndex' => $table->addIndex('id', Key::PRIMARY),
            'primary' => $table->addColumn('id', Type::INT)->primary(),
            'autoIncrement' => $table->addColumn('id', Type::INT)->autoIncrement(),
        };

        unset($table);
    }

    public static function primaryKeyOnAnExistingTableProvider(): array
    {
        return [
            'addIndex' => ['addIndex'],
            'primary' => ['primary'],
            'autoIncrement' => ['autoIncrement'],
        ];
    }

    public function testEveryColumnChangeIsAStatementOfItsOwnOnSqlite(): void
    {
        $table = new Table('posts', new SqliteDialect());
        $table->setAction(TableAction::ALTER);
        $table->addColumn('slug', Type::VARCHAR, 255)->index();
        $table->addColumn('summary', Type::TEXT)->nullable();
        $table->renameColumn('body', 'content');
        $table->dropColumn('image');

        $this->assertSame([
            'ALTER TABLE `posts` ADD COLUMN `slug` VARCHAR(255) NOT NULL;',
            'ALTER TABLE `posts` ADD COLUMN `summary` TEXT NULL;',
            'ALTER TABLE `posts` RENAME COLUMN `body` TO `content`;',
            'ALTER TABLE `posts` DROP COLUMN `image`;',
            'CREATE INDEX `posts_slug_index` ON `posts` (`slug`);',
        ], $table->getStatements());
    }

    #[DataProvider('compositePrimaryKeyProvider')]
    public function testCompositePrimaryKeyWithAutoIncrementIsOneKey(string $dialectClass, string $expectedSql): void
    {
        $table = new Table('items', new $dialectClass());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT)->autoIncrement();
        $table->addColumn('tenant_id', Type::INT)->primary();

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function compositePrimaryKeyProvider(): array
    {
        return [
            'mysql' => [MysqlDialect::class, 'CREATE TABLE `items` (`id` INT NOT NULL AUTO_INCREMENT, `tenant_id` INT NOT NULL, PRIMARY KEY (`id`, `tenant_id`));'],
            'pgsql' => [PgsqlDialect::class, 'CREATE TABLE "items" ("id" INT NOT NULL GENERATED BY DEFAULT AS IDENTITY, "tenant_id" INT NOT NULL, PRIMARY KEY ("id", "tenant_id"));'],
        ];
    }

    public function testCompositePrimaryKeyWithAutoIncrementThrowsOnSqlite(): void
    {
        $table = new Table('items', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT)->autoIncrement();
        $table->addColumn('tenant_id', Type::INT)->primary();

        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessage('autoIncrement() in a primary key over several columns');

        unset($table);
    }

    public function testCompositePrimaryKeyWithoutAutoIncrementOnSqlite(): void
    {
        $table = new Table('items', new SqliteDialect());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('id', Type::INT)->primary();
        $table->addColumn('tenant_id', Type::INT)->primary();

        $this->assertEquals('CREATE TABLE `items` (`id` INT NOT NULL, `tenant_id` INT NOT NULL, PRIMARY KEY (`id`, `tenant_id`));', $table->getSql());
    }

    public function testEmptyIndexNameGetsTheDefaultName(): void
    {
        $table = new Table('users');
        $table->setAction(TableAction::ALTER);
        $table->addIndex('email', Key::UNIQUE, '');

        $this->assertSame('users_email_unique', $table->getIndexes()[0]->getName());
    }

    public function testSameKeyTwiceIsOneIndex(): void
    {
        $table = new Table('users');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('email', Type::VARCHAR, 255)->index()->index()->unique()->unique();
        $table->addColumn('name', Type::VARCHAR, 255)->index('idx_name')->index('idx_name');

        $this->assertSame(
            [['users_email_index', Key::INDEX], ['users_email_unique', Key::UNIQUE], ['idx_name', Key::INDEX]],
            array_map(fn ($index) => [$index->getName(), $index->getType()], $table->getIndexes())
        );
    }

    public function testIndexNamesAreComparedStrictly(): void
    {
        $table = new Table('users');
        $table->setAction(TableAction::ALTER);
        $table->addIndex('email', Key::INDEX, '1');
        $table->addIndex('email', Key::INDEX, '01');

        $this->assertSame(['1', '01'], array_map(fn ($index) => $index->getName(), $table->getIndexes()));
    }

    public function testSameColumnWithTwoGivenNamesIsTwoIndexes(): void
    {
        $table = new Table('users');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('email', Type::VARCHAR, 255)->index('idx_a')->index('idx_b');

        $this->assertSame(['idx_a', 'idx_b'], array_map(fn ($index) => $index->getName(), $table->getIndexes()));
    }

    #[DataProvider('quotedValueProvider')]
    public function testTextValuesAreEscaped(string $dialectClass, string $expectedSql): void
    {
        $table = new Table('people', new $dialectClass());
        $table->setAction(TableAction::CREATE);
        $table->addColumn('name', Type::VARCHAR, 255)->default("O'Brien");
        $table->addColumn('folder', Type::VARCHAR, 255)->default('C:\\temp\\');

        $this->assertEquals($expectedSql, $table->getSql());
    }

    public static function quotedValueProvider(): array
    {
        return [
            'mysql' => [MysqlDialect::class, "CREATE TABLE `people` (`name` VARCHAR(255) NOT NULL DEFAULT 'O''Brien', `folder` VARCHAR(255) NOT NULL DEFAULT 'C:\\\\temp\\\\');"],
            'sqlite' => [SqliteDialect::class, "CREATE TABLE `people` (`name` VARCHAR(255) NOT NULL DEFAULT 'O''Brien', `folder` VARCHAR(255) NOT NULL DEFAULT 'C:\\temp\\');"],
            'pgsql' => [PgsqlDialect::class, "CREATE TABLE \"people\" (\"name\" VARCHAR(255) NOT NULL DEFAULT 'O''Brien', \"folder\" VARCHAR(255) NOT NULL DEFAULT 'C:\\temp\\');"],
        ];
    }

    public function testCommentAndEnumValuesAreEscapedOnMysql(): void
    {
        $table = new Table('people');
        $table->setAction(TableAction::CREATE);
        $table->addColumn('kind', Type::ENUM, ["it's", 'b'])->comment("Bob's kind");

        $this->assertEquals("CREATE TABLE `people` (`kind` ENUM('it''s', 'b') NOT NULL COMMENT 'Bob''s kind');", $table->getSql());
    }

    public function testModifiedDefaultIsEscapedOnPgsql(): void
    {
        $table = new Table('people', new PgsqlDialect());
        $table->setAction(TableAction::ALTER);
        $table->modifyColumn('name', Type::VARCHAR, 255)->default("O'Brien");

        $this->assertStringContainsString("SET DEFAULT 'O''Brien'", $table->getSql());
    }

    public function testLongIndexNameIsNotCutInsideACharacter(): void
    {
        $table = new Table('a' . str_repeat('ü', 40));
        $table->setAction(TableAction::CREATE);
        $table->addColumn('title', Type::VARCHAR, 255)->index();

        $name = $table->getIndexes()[0]->getName();

        $this->assertTrue(mb_check_encoding($name, 'UTF-8'));
        $this->assertLessThanOrEqual(63, strlen($name));
    }

    public function testDropIndexAddsNoColumn(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->dropIndex('idx_name');
        $table->dropIndex('idx_title');

        $this->assertSame([], $table->getColumns());
        $this->assertSame(['idx_name', 'idx_title'], $table->getDroppedIndexes());
    }

    public function testAfterColumn(): void
    {
        $table = new Table('test');
        $table->setAction(TableAction::ALTER);
        $table->addColumn('profile_id', Type::INT, 11)->after('id');

        $expectedSql = 'ALTER TABLE `test` ADD COLUMN `profile_id` INT(11) NOT NULL AFTER `id`;';

        $this->assertEquals($expectedSql, $table->getSql());
    }
}
