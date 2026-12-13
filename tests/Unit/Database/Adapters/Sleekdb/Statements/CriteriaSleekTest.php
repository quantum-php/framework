<?php

namespace Quantum\Tests\Unit\Database\Adapters\Sleekdb\Statements;

use Quantum\Tests\Unit\Database\Adapters\Sleekdb\SleekDbalTestCase;
use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Database\Adapters\Sleekdb\SleekDbal;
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

        $this->assertIsArray($events);

        $this->assertCount(1, $events);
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
