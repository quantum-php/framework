<?php

namespace Quantum\Tests\Unit\Database\Adapters\Idiorm\Statements;

use Quantum\Tests\Unit\Database\Adapters\Idiorm\IdiormDbalTestCase;
use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Adapters\Idiorm\IdiormDbal;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Database\Expression;
use ORM;

class CriteriaIdiormTest extends IdiormDbalTestCase
{
    public function testIdiormCriteriaEquals(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $user = $userProfileModel->criteria('firstname', '=', 'John')->first();

        $this->assertEquals('John', $user->prop('firstname'));

        $this->assertEquals('Doe', $user->prop('lastname'));
    }

    public function testIdiormCriteriaNotEquals(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $user = $userProfileModel->criteria('firstname', '!=', 'John')->first();

        $this->assertEquals('Jane', $user->prop('firstname'));
    }

    public function testIdiormCriteriaGreaterAndGreaterOrEqual(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('age', '>', 35)->get();

        $this->assertCount(1, $users);

        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('age', '>=', 35)->get();

        $this->assertCount(2, $users);
    }

    public function testIdiormCriteriaSmallerAndSmallerOrEqual(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('age', '<', 35)->get();

        $this->assertCount(0, $users);

        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('age', '<=', 35)->get();

        $this->assertCount(1, $users);
    }

    public function testIdiormCriteriaInAndNotIn(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('age', 'IN', [35, 40, 45])->get();

        $this->assertCount(2, $users);

        $this->assertEquals('John', $users[0]->prop('firstname'));

        $this->assertEquals('Jane', $users[1]->prop('firstname'));

        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('age', 'NOT IN', [30, 40, 45])->get();

        $this->assertCount(1, $users);

        $this->assertEquals('Jane', $users[0]->prop('firstname'));
    }

    #[DataProvider('notSingleValues')]
    public function testIdiormCriteriaRejectsInItemThatIsNotASingleValue(mixed $item, string $type): void
    {
        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage("Each item of an `IN` list must be a single value, `{$type}` given");

        (new IdiormDbal('profiles'))->criteria('age', 'IN', [35, $item]);
    }

    #[DataProvider('notSingleValues')]
    public function testIdiormOrCriteriasRejectsInItemThatIsNotASingleValue(mixed $item, string $type): void
    {
        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage("Each item of an `NOT IN` list must be a single value, `{$type}` given");

        (new IdiormDbal('profiles'))->criterias([['age', 'NOT IN', [35, $item]], ['age', '=', 45]]);
    }

    public static function notSingleValues(): array
    {
        return [
            'array' => [[45], 'array'],
            'object' => [new \stdClass(), 'stdClass'],
            'expression' => [new Expression('45'), Expression::class],
        ];
    }

    public function testIdiormCriteriaInAcceptsSingleValues(): void
    {
        $stringable = new class () {
            public function __toString(): string
            {
                return '45';
            }
        };

        $users = (new IdiormDbal('profiles'))->criteria('age', 'IN', ['35', 1.5, true, null, $stringable])->get();

        $this->assertCount(2, $users);
    }

    public function testIdiormCriteriaInAcceptsNamedKeys(): void
    {
        $users = (new IdiormDbal('profiles'))->criteria('age', 'IN', ['first' => 35, 'second' => 45])->get();

        $this->assertCount(2, $users);
    }

    public function testIdiormCriteriaLikeAndNotLike(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('firstname', 'LIKE', '%Jo%')->get();

        $this->assertCount(1, $users);

        $this->assertEquals('John', $users[0]->prop('firstname'));

        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('firstname', 'LIKE', '%J%')->get();

        $this->assertCount(2, $users);

        $this->assertEquals('Jane', $users[1]->prop('firstname'));

        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('firstname', 'NOT LIKE', '%Jo%')->get();

        $this->assertCount(1, $users);

        $this->assertEquals('Jane', $users[0]->prop('firstname'));
    }

    public function testIdiormCriteriaNullAndNotNull(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('firstname', 'NULL', '')->get();

        $this->assertCount(0, $users);

        $userProfileModel = new IdiormDbal('profiles');

        $users = $userProfileModel->criteria('firstname', 'NOT NULL', '')->get();

        $this->assertCount(2, $users);

        $this->assertEquals('John', $users[0]->prop('firstname'));

        $this->assertEquals('Jane', $users[1]->prop('firstname'));
    }

    public function testIdiormCriteriaWithExpression(): void
    {
        $now = '2035-01-01 00:00:00';

        $eventModel = new IdiormDbal('events');

        $events = $eventModel->criteria('started_at', '>=', new Expression("'$now'"))->get();

        $this->assertCount(1, $events);

        $this->assertEquals('2040-02-14 10:15:12', $events[0]->prop('started_at'));
    }

    public function testIdiormCriteriaArrayValueIsNotRawSql(): void
    {
        $eventModel = new IdiormDbal('events');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('An array value is supported only with the `IN` and `NOT IN` operators, not with `>=`');

        $eventModel->criteria('started_at', '>=', ['fn' => "'' OR 1=1"]);
    }

    public function testIdiormCriteriaColumnsEqual(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $userProfileModel->join('user_events', ['user_events.user_id', '=', 'profiles.user_id'])
            ->join('events', ['user_events.event_id', '=', 'events.id'])
            ->criteria('profiles.country', '#=#', 'events.country')
            ->get();

        $expectedQuery = 'SELECT * FROM `profiles` JOIN `user_events` ON `user_events`.`user_id` = `profiles`.`user_id` JOIN `events` ON `user_events`.`event_id` = `events`.`id` WHERE `profiles`.`country` = `events`.`country`';

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    public function testIdiormCriteriaColumnsEqualWithReservedWord(): void
    {
        IdiormDbal::execute('CREATE TABLE reserved (`order` INTEGER, `position` INTEGER)');
        IdiormDbal::execute('INSERT INTO reserved VALUES (1, 1), (1, 2)');

        $rows = (new IdiormDbal('reserved'))->criteria('order', '#=#', 'position')->get();

        IdiormDbal::execute('DROP TABLE reserved');

        $this->assertCount(1, $rows);
    }

    public function testIdiormCriteriaWithExpressionOnReservedWord(): void
    {
        IdiormDbal::execute('CREATE TABLE reserved (`order` INTEGER, `position` INTEGER)');
        IdiormDbal::execute('INSERT INTO reserved VALUES (1, 1), (3, 2)');

        $rows = (new IdiormDbal('reserved'))->criteria('order', '>', new Expression('1 + 1'))->get();

        IdiormDbal::execute('DROP TABLE reserved');

        $this->assertCount(1, $rows);
    }

    public function testIdiormCriteriaQuotesColumnsWithTheQuoteCharacterOfTheConnection(): void
    {
        ORM::configure('identifier_quote_character', '"');

        try {
            (new IdiormDbal('events'))
                ->criteria('events.title', '#=#', 'country')
                ->criteria('started_at', '>=', new Expression("date('now')"))
                ->criterias([['events.title', '=', 'Music'], ['started_at', '>=', new Expression("date('now')")]])
                ->get();
        } finally {
            ORM::configure('identifier_quote_character', '`');
        }

        $expectedQuery = 'SELECT * FROM "events" WHERE "events"."title" = "country" AND "started_at" >= date(\'now\') AND ("events"."title" = \'Music\' OR "started_at" >= date(\'now\'))';

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    public function testIdiormCriteriaColumnsEqualRejectsInvalidValue(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The column name `events.country OR 1=1` is not valid');

        $userProfileModel->criteria('profiles.country', '#=#', 'events.country OR 1=1');
    }

    public function testIdiormCriteriaColumnsEqualRejectsInvalidColumn(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The column name `profiles.country = 1 OR 1` is not valid');

        $userProfileModel->criteria('profiles.country = 1 OR 1', '#=#', 'events.country');
    }

    public function testIdiormCriteriaColumnsEqualRejectsTrailingNewline(): void
    {
        $userProfileModel = new IdiormDbal('profiles');

        $this->expectException(DatabaseException::class);

        $userProfileModel->criteria('profiles.country', '#=#', "events.country\n");
    }

    public function testIdiormCriteriaWithExpressionRejectsInvalidColumn(): void
    {
        $eventModel = new IdiormDbal('events');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The column name `started_at = 1 OR 1` is not valid');

        $eventModel->criteria('started_at = 1 OR 1', '>=', new Expression('date("now")'));
    }

    public function testIdiormMultipleAndCriterias(): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias(
            ['title', '=', 'Music'],
            ['country', '=', 'Island'],
            ['started_at', '>=', new Expression('date("now")')]
        )->get();

        $expectedQuery = "SELECT * FROM `events` WHERE `title` = 'Music' AND `country` = 'Island' AND `started_at` >= date(\"now\")";

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    public function testIdiormMultipleOrCriterias(): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias([
            ['title', '=', 'Music'],
            ['title', '=', 'Dance'],
            ['title', '=', 'Art'],
        ])->groupBy('title')->get();

        $expectedQuery = "SELECT * FROM `events` WHERE (`title` = 'Music' OR `title` = 'Dance' OR `title` = 'Art') GROUP BY `title`";

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    public function testIdiormAndOrCriterias(): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias([
            ['title', '=', 'Music'],
            ['title', '=', 'Design'],
        ], ['country', '=', 'Ireland'])->get();

        $expectedQuery = "SELECT * FROM `events` WHERE (`title` = 'Music' OR `title` = 'Design') AND `country` = 'Ireland'";

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    #[DataProvider('orGroupKeys')]
    public function testIdiormOrCriteriasWithAnyKeys(array $group): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias($group, ['country', '=', 'Ireland'])->get();

        $expectedQuery = "SELECT * FROM `events` WHERE (`title` = 'Music' OR `title` = 'Art') AND `country` = 'Ireland'";

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    public static function orGroupKeys(): array
    {
        return [
            'string keys' => [['first' => ['title', '=', 'Music'], 'second' => ['title', '=', 'Art']]],
            'no key 0' => [[1 => ['title', '=', 'Music'], 2 => ['title', '=', 'Art']]],
            'a gap' => [[0 => ['title', '=', 'Music'], 2 => ['title', '=', 'Art']]],
            'key 0 last' => [[1 => ['title', '=', 'Music'], 0 => ['title', '=', 'Art']]],
        ];
    }

    public function testIdiormCriteriasWithNamedConditionAndArrayValueFirst(): void
    {
        $events = (new IdiormDbal('events'))->criterias(['value' => ['Dance', 'Art'], 'column' => 'title', 'operator' => 'IN'])->get();

        $this->assertNotEmpty($events);

        foreach ($events as $event) {
            $this->assertContains($event->prop('title'), ['Dance', 'Art']);
        }
    }

    public function testIdiormOrCriteriasWithNamedConditions(): void
    {
        $events = (new IdiormDbal('events'))->criterias([
            ['value' => 'Film', 'column' => 'title', 'operator' => '='],
            ['title', '=', 'Art'],
        ])->get();

        $this->assertCount(2, $events);
    }

    public function testIdiormCriteriasWithArrayObjectGivesNoDeprecation(): void
    {
        $deprecations = [];

        set_error_handler(function (int $severity, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;
            return true;
        }, E_DEPRECATED);

        try {
            $events = (new IdiormDbal('events'))->criterias(new \ArrayObject(['title', '=', 'Film']))->get();
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $events);

        $this->assertSame([], $deprecations);
    }

    public function testIdiormOrCriteriasRejectsInvalidNamedColumn(): void
    {
        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The column name `title OR 1=1` is not valid');

        (new IdiormDbal('events'))->criterias([
            ['column' => 'title OR 1=1', 'operator' => '=', 'value' => 'Film'],
            ['title', '=', 'Art'],
        ]);
    }

    public function testIdiormCriteriasWithNamedCondition(): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias(['column' => 'title', 'operator' => '=', 'value' => 'Music'])->get();

        $this->assertEquals("SELECT * FROM `events` WHERE `title` = 'Music'", IdiormDbal::lastQuery());
    }

    #[DataProvider('orGroupOperators')]
    public function testIdiormOrCriteriasSupportTheOperatorsOfCriteria(array $condition, string $expectedSql): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias([$condition, ['title', '=', 'Music']])->get();

        $this->assertEquals("SELECT * FROM `events` WHERE ({$expectedSql} OR `title` = 'Music')", IdiormDbal::lastQuery());
    }

    public static function orGroupOperators(): array
    {
        return [
            'IN' => [['id', 'IN', [1, 2]], "`id` IN ('1', '2')"],
            'IN with named keys' => [['id', 'IN', ['first' => 1, 'second' => 2]], "`id` IN ('1', '2')"],
            'NOT IN' => [['events.id', 'NOT IN', [1, 2]], "`events`.`id` NOT IN ('1', '2')"],
            'NULL' => [['started_at', 'NULL'], '`started_at` IS NULL'],
            'NULL with a value' => [['started_at', 'NULL', ''], '`started_at` IS NULL'],
            'NOT NULL' => [['started_at', 'NOT NULL'], '`started_at` IS NOT NULL'],
            '#=#' => [['events.title', '#=#', 'country'], '`events`.`title` = `country`'],
            'LIKE' => [['title', 'LIKE', '%Da%'], "`title` LIKE '%Da%'"],
            'NOT LIKE' => [['title', 'NOT LIKE', '%Da%'], "`title` NOT LIKE '%Da%'"],
            '!=' => [['title', '!=', 'Art'], "`title` != 'Art'"],
            '>' => [['id', '>', 2], "`id` > '2'"],
            '<' => [['id', '<', 3], "`id` < '3'"],
            '<=' => [['id', '<=', 3], "`id` <= '3'"],
        ];
    }

    public function testIdiormOrCriteriasBindTheValuesInOrder(): void
    {
        $events = (new IdiormDbal('events'))->criterias(
            [
                ['id', 'IN', [1, 4]],
                ['started_at', 'NULL'],
                ['title', '=', 'Film'],
            ],
            ['country', '=', 'Ireland'],
            [
                ['title', '=', 'Film'],
                ['id', 'NOT IN', [4, 5]],
            ]
        )->get();

        $expectedQuery = "SELECT * FROM `events` WHERE (`id` IN ('1', '4') OR `started_at` IS NULL OR `title` = 'Film')"
            . " AND `country` = 'Ireland' AND (`title` = 'Film' OR `id` NOT IN ('4', '5'))";

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());

        $this->assertCount(1, $events);

        $this->assertEquals('Film', $events[0]->prop('title'));
    }

    public function testIdiormOrCriteriasInQueryWithJoin(): void
    {
        $events = (new IdiormDbal('events'))
            ->join('user_events', ['user_events.event_id', '=', 'events.id'])
            ->criterias([['user_id', 'IN', [1]], ['events.title', '=', 'Music']], ['title', '!=', 'Film'])
            ->get();

        $this->assertNotEmpty($events);

        $this->assertStringEndsWith(
            "WHERE (`user_id` IN ('1') OR `events`.`title` = 'Music') AND `events`.`title` != 'Film'",
            IdiormDbal::lastQuery()
        );
    }

    public function testIdiormOrCriteriasNameTheTableInQueryWithJoin(): void
    {
        $events = (new IdiormDbal('events'))
            ->join('user_events', ['user_events.event_id', '=', 'events.id'])
            ->criterias([['id', '=', 1], ['title', '=', 'Music'], ['user_events.user_id', '=', 1]])
            ->get();

        $this->assertNotEmpty($events);

        $this->assertStringEndsWith(
            "WHERE (`events`.`id` = '1' OR `events`.`title` = 'Music' OR `user_events`.`user_id` = '1')",
            IdiormDbal::lastQuery()
        );
    }

    public function testIdiormOrCriteriasKeepTheConditionsBeforeThem(): void
    {
        $eventsModel = (new IdiormDbal('events'))->criteria('country', '=', 'Ireland');

        $eventsModel->criterias([['title', '=', 'Music'], ['title', '=', 'Art']])->get();

        $this->assertEquals(
            "SELECT * FROM `events` WHERE `country` = 'Ireland' AND (`title` = 'Music' OR `title` = 'Art')",
            IdiormDbal::lastQuery()
        );
    }

    public function testIdiormInvalidOrCriteriasLeaveTheQueryUnchanged(): void
    {
        $eventsModel = (new IdiormDbal('events'))->criteria('country', '=', 'Ireland');

        try {
            $eventsModel->criterias([['title', '=', 'Music'], ['title', '~', 'Art']]);
            $this->fail('The operator is not supported');
        } catch (DatabaseException) {
            $eventsModel->get();
        }

        $this->assertEquals("SELECT * FROM `events` WHERE `country` = 'Ireland'", IdiormDbal::lastQuery());
    }

    public function testIdiormOrCriteriasColumnsEqualRejectsInvalidValue(): void
    {
        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The column name `country OR 1=1` is not valid');

        (new IdiormDbal('events'))->criterias([['title', '#=#', 'country OR 1=1'], ['title', '=', 'Music']]);
    }

    public function testIdiormOrCriteriasWithTableColumn(): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias([
            ['events.title', '=', 'Music'],
            ['events.title', '=', 'Dance'],
        ])->get();

        $expectedQuery = "SELECT * FROM `events` WHERE (`events`.`title` = 'Music' OR `events`.`title` = 'Dance')";

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    public function testIdiormOrCriteriasWithExpression(): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->criterias([
            ['started_at', '>=', new Expression('date("now")')],
            ['title', '=', 'Music'],
        ])->get();

        $expectedQuery = "SELECT * FROM `events` WHERE (`started_at` >= date(\"now\") OR `title` = 'Music')";

        $this->assertEquals($expectedQuery, IdiormDbal::lastQuery());
    }

    public function testIdiormOrCriteriasRejectsArrayValue(): void
    {
        $eventsModel = new IdiormDbal('events');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('An array value is supported only with the `IN` and `NOT IN` operators, not with `=`');

        $eventsModel->criterias([
            ['title', '=', ['fn' => "'' OR 1=1"]],
            ['title', '=', 'Music'],
        ]);
    }

    public function testIdiormOrCriteriasRejectsInvalidOperator(): void
    {
        $eventsModel = new IdiormDbal('events');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The operator `= 1 OR 1=1 OR title =` is not supported');

        $eventsModel->criterias([
            ['title', '=', 'Music'],
            ['title', '= 1 OR 1=1 OR title =', 'Dance'],
        ]);
    }

    public function testIdiormOrCriteriasRejectsColumnThatIsNotText(): void
    {
        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The column name `int` is not valid');

        (new IdiormDbal('events'))->criterias([[5, '=', 'Music'], ['title', '=', 'Dance']]);
    }

    public function testIdiormOrCriteriasRejectsInvalidColumn(): void
    {
        $eventsModel = new IdiormDbal('events');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('The column name `title` = 1 OR 1=1 -- ` is not valid');

        $eventsModel->criterias([
            ['title', '=', 'Music'],
            ['title` = 1 OR 1=1 -- ', '=', 'Dance'],
        ]);
    }

    public function testIdiormHaving(): void
    {
        $eventsModel = new IdiormDbal('events');

        $events = $eventsModel->criteria('title', '=', 'Music')
            ->groupBy('country')
            ->having('country', '=', 'Ireland')
            ->get();

        $this->assertIsArray($events);

        $this->assertCount(1, $events);

        $this->assertEquals('Music', $events[0]->prop('title'));

        $this->assertEquals('Ireland', $events[0]->prop('country'));
    }

    public function testIdiormIsNull(): void
    {
        $eventsModel = new IdiormDbal('events');

        $events = $eventsModel->isNull('started_at')->get();

        $this->assertCount(2, $events);

        $this->assertEquals('Art', $events[0]->prop('title'));

        $this->assertEquals('Music', $events[1]->prop('title'));
    }

    public function testIdiormIsNotNull(): void
    {
        $eventsModel = new IdiormDbal('events');

        $eventsModel->isNotNull('started_at');

        $events = $eventsModel->get();

        $this->assertGreaterThan(0, count($events));

        foreach ($events as $event) {
            $this->assertNotNull($event->prop('started_at'));
        }
    }
}
