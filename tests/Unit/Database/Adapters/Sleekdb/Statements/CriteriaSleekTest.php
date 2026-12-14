<?php

namespace Quantum\Tests\Unit\Database\Adapters\Sleekdb\Statements;

use Quantum\Tests\Unit\Database\Adapters\Sleekdb\SleekDbalTestCase;
use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Adapters\Sleekdb\SleekDbal;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Database\Expression;

class CriteriaSleekTest extends SleekDbalTestCase
{
    public $userProfileModel;
    public function testSleekCriteriaEquals(): void
    {
        $this->userProfileModel = new SleekDbal('profiles');

        $user = $this->userProfileModel->criteria('firstname', '=', 'John')->first();

        $this->assertEquals('John', $user->prop('firstname'));

        $this->assertEquals('Doe', $user->prop('lastname'));
    }

    public function testSleekCriteriaNotEquals(): void
    {
        $this->userProfileModel = new SleekDbal('profiles');

        $user = $this->userProfileModel->criteria('firstname', '!=', 'John')->first();

        $this->assertEquals('Jane', $user->prop('firstname'));

        $this->assertEquals('Du', $user->prop('lastname'));
    }

    public function testSleekCriteriaGreaterAndGreaterOrEqual(): void
    {
        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', '>', 35)->get();

        $this->assertCount(1, $users);

        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', '>=', 35)->get();

        $this->assertCount(2, $users);
    }

    public function testSleekCriteriaSmallerAndSmallerOrEqual(): void
    {
        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', '<', 35)->get();

        $this->assertCount(0, $users);

        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', '<=', 35)->get();

        $this->assertCount(1, $users);
    }

    public function testSleekCriteriaInAndNotIn(): void
    {
        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', 'IN', [35, 40, 45])->orderBy('age', 'desc')->get();

        $this->assertCount(2, $users);

        $this->assertEquals('John', $users[0]->firstname);

        $this->assertEquals('Jane', $users[1]->firstname);

        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', 'NOT IN', [30, 40, 45])->get();

        $this->assertCount(1, $users);

        $this->assertEquals('Jane', $users[0]->firstname);
    }

    public function testSleekCriteriaLikeAndNotLike(): void
    {
        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('firstname', 'LIKE', '%Jo%')->get();

        $this->assertCount(1, $users);

        $this->assertEquals('John', $users[0]->firstname);

        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('firstname', 'LIKE', '%J%')->orderBy('firstname', 'desc')->get();

        $this->assertCount(2, $users);

        $this->assertEquals('Jane', $users[1]->firstname);

        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('firstname', 'NOT LIKE', '%Jo%')->get();

        $this->assertCount(1, $users);

        $this->assertEquals('Jane', $users[0]->firstname);
    }

    public function testSleekCriteriaBetweenAndNotBetween(): void
    {
        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', 'BETWEEN', [20, 40])->get();

        $this->assertCount(1, $users);

        $this->assertEquals('Jane', $users[0]->firstname);

        $this->userProfileModel = new SleekDbal('profiles');

        $users = $this->userProfileModel->criteria('age', 'NOT BETWEEN', [0, 40])->get();

        $this->assertCount(1, $users);

        $this->assertEquals('John', $users[0]->firstname);
    }

    public function testSleekCriteriaRejectsExpression(): void
    {
        $eventsModel = new SleekDbal('events');

        $this->expectException(DatabaseException::class);

        $this->expectExceptionMessage('Expressions are not supported by the SleekDB adapter');

        $eventsModel->criteria('started_at', '>=', new Expression('date("now")'));
    }

    public function testSleekMultipleAndCriterias(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->criterias(
            ['title', '=', 'Music'],
            ['started_at', '>=', new \DateTime('2020-12-01')]
        )->get();

        $this->assertIsArray($events);

        $this->assertEquals('Music', $events[0]->title);

        $this->assertGreaterThan('2020-12-01', $events[0]->started_at);

    }

    #[DataProvider('titlesWithSpecialCharacters')]
    public function testSleekCriteriaFindsValueWithSpecialCharacters(string $title): void
    {
        foreach ([$title, 'Other title'] as $value) {
            $event = new SleekDbal('events');
            $event->create();
            $event->prop('title', $value);
            $event->save();
        }

        foreach ([['=', $title], ['IN', [$title]], ['LIKE', $title], ['LIKE', '%' . $title . '%']] as [$operator, $value]) {
            $events = (new SleekDbal('events'))->criteria('title', $operator, $value)->get();

            $this->assertCount(1, $events, $operator);

            $this->assertSame($title, $events[0]->prop('title'));
        }

        foreach ([['!=', $title], ['NOT IN', [$title]], ['NOT LIKE', $title]] as [$operator, $value]) {
            $this->assertCount(8, (new SleekDbal('events'))->criteria('title', $operator, $value)->get(), $operator);
        }
    }

    public static function titlesWithSpecialCharacters(): array
    {
        $titles = ['john.doe@example.com', 'What?', 'C++ * 2', '(draft)', '[draft]', 'a[b', 'a]b', 'x^y', '{id}', 'a|b', '$5', 'a\\b', 'a\\[b', 'a\\-b', 'a/b', 'a-b', '#1: <b>!='];

        return array_combine($titles, array_map(fn (string $title): array => [$title], $titles));
    }

    public function testSleekCriteriaLikeKeepsItsWildcards(): void
    {
        $this->assertCount(3, (new SleekDbal('events'))->criteria('title', 'LIKE', 'M_s%')->get());
    }

    public function testSleekMultipleOrCriterias(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->criterias([
            ['title', '=', 'Music'],
            ['title', '=', 'Dance'],
            ['title', '=', 'Art'],
        ])->get();

        $this->assertIsArray($events);

        $this->assertCount(5, $events);
    }

    public function testSleekAndOrCriterias(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->criterias([
            ['title', '=', 'Dance'],
            ['title', '=', 'Art'],
        ], ['country', '=', 'Ireland'])->get();

        $this->assertSame([], $events);
    }

    #[DataProvider('orGroupsWithOtherConditions')]
    public function testSleekOrGroupIsKeptTogether(array $criterias, array $expectedIds): void
    {
        $events = (new SleekDbal('events'))->criterias(...$criterias)->get();

        $this->assertEqualsCanonicalizing($expectedIds, array_map(fn (SleekDbal $event): int => $event->prop('id'), $events));
    }

    public static function orGroupsWithOtherConditions(): array
    {
        $music = ['title', '=', 'Music'];
        $design = ['title', '=', 'Design'];
        $ireland = ['country', '=', 'Ireland'];
        $island = ['country', '=', 'Island'];

        return [
            'group alone' => [[[$music, $design]], [2, 3, 4, 7]],
            'group first' => [[[$music, $design], $ireland], [3, 4]],
            'group last' => [[$ireland, [$music, $design]], [3, 4]],
            'group between' => [[['id', '>', 2], [$music, $design], ['id', '<', 7]], [3, 4]],
            'two groups' => [[[$music, $design], [$ireland, $island]], [3, 4, 7]],
            'group with one condition' => [[[$music], $ireland], [4]],
        ];
    }

    public function testSleekInvalidOrGroupLeavesTheQueryUnchanged(): void
    {
        $eventsModel = (new SleekDbal('events'))->criteria('country', '=', 'Ireland');

        try {
            $eventsModel->criterias([['title', '=', 'Film'], ['title', '~', 'Music']]);
            $this->fail('The operator is not supported');
        } catch (DatabaseException) {
            $this->assertCount(3, $eventsModel->get());
        }
    }

    #[DataProvider('orGroupKeys')]
    public function testSleekOrCriteriasWithAnyKeys(array $group): void
    {
        $expected = (new SleekDbal('events'))->criterias([
            ['title', '=', 'Music'],
            ['title', '=', 'Art'],
        ])->get();

        $events = (new SleekDbal('events'))->criterias($group)->get();

        $this->assertNotEmpty($events);

        $this->assertCount(count($expected), $events);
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

    public function testSleekCriteriasWithNamedConditionAndArrayValueFirst(): void
    {
        $events = (new SleekDbal('events'))->criterias(['value' => ['Dance', 'Art'], 'column' => 'title', 'operator' => 'IN'])->get();

        $this->assertNotEmpty($events);

        foreach ($events as $event) {
            $this->assertContains($event->prop('title'), ['Dance', 'Art']);
        }
    }

    public function testSleekOrCriteriasWithNamedConditions(): void
    {
        $events = (new SleekDbal('events'))->criterias([
            ['value' => 'Film', 'column' => 'title', 'operator' => '='],
            ['title', '=', 'Art'],
        ])->get();

        $this->assertCount(2, $events);
    }

    public function testSleekCriteriasWithArrayObjectGivesNoDeprecation(): void
    {
        $deprecations = [];

        set_error_handler(function (int $severity, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;
            return true;
        }, E_DEPRECATED);

        try {
            $events = (new SleekDbal('events'))->criterias(new \ArrayObject(['title', '=', 'Film']))->get();
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $events);

        $this->assertSame([], $deprecations);
    }

    public function testSleekCriteriasWithNamedCondition(): void
    {
        $events = (new SleekDbal('events'))->criterias(['column' => 'title', 'operator' => '=', 'value' => 'Dance'])->get();

        $this->assertNotEmpty($events);

        foreach ($events as $event) {
            $this->assertEquals('Dance', $event->prop('title'));
        }
    }

    public function testSleekHaving(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->criteria('title', '=', 'Music')
            ->having('country', '=', 'Ireland')
            ->get();

        $this->assertIsArray($events);

        $this->assertCount(1, $events);
    }

    public function testSleekIsNull(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->isNull('started_at')->orderBy('id', 'asc')->get();

        $this->assertCount(2, $events);

        $this->assertEquals('Art', $events[0]->prop('title'));

        $this->assertEquals('Music', $events[1]->prop('title'));
    }

    public function testSleekIsNotNull(): void
    {
        $eventsModel = new SleekDbal('events');

        $eventsModel->isNotNull('started_at');

        $events = $eventsModel->get();

        $this->assertGreaterThan(0, count($events));

        foreach ($events as $event) {
            $this->assertNotNull($event->prop('started_at'));
        }
    }
}
