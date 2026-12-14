<?php

namespace Quantum\Tests\Unit\Database\Adapters\Sleekdb\Statements;

use Quantum\Tests\Unit\Database\Adapters\Sleekdb\SleekDbalTestCase;
use Quantum\Tests\_root\shared\Models\TestProfileModel;
use Quantum\Tests\_root\shared\Models\TestUserModel;
use Quantum\Database\Adapters\Sleekdb\SleekDbal;
use Quantum\Model\Factories\ModelFactory;

class ReducerSleekTest extends SleekDbalTestCase
{
    public function testSleekSelect(): void
    {
        $userProfileModel = new SleekDbal('profiles');

        $user = $userProfileModel->select('age')->first();

        $this->assertCount(2, $user->asArray());

        new SleekDbal('users');

        $user = $userProfileModel
            ->select('id', ['firstname' => 'name'], ['lastname' => 'surname'], 'age')
            ->orderBy('id', 'asc')
            ->get();

        $this->assertEquals('John', $user[0]->name);

        $this->assertEquals('Doe', $user[0]->surname);
    }

    public function testSleekGroupBy(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->groupBy('country')->get();

        $this->assertCount(4, $events);

        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->groupBy('title')->get();

        $this->assertCount(5, $events);
    }

    public function testSleekOrderBy(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->orderBy('title', 'desc')->get();

        $this->assertEquals('Music', $events[0]->title);

        $this->assertEquals('Art', $events[count($events) - 1]->title);
    }

    public function testSleekOrderByColumnWithTableName(): void
    {
        $ids = fn (string $direction): array => array_map(
            fn (SleekDbal $event): int => $event->prop('id'),
            (new SleekDbal('events'))->orderBy('events.id', $direction)->get()
        );

        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $ids('asc'));

        $this->assertSame([7, 6, 5, 4, 3, 2, 1], $ids('desc'));
    }

    public function testSleekOrderByColumnWithTableNameInJoin(): void
    {
        $emails = fn (string $direction): array => array_map(
            fn ($user): string => $user->prop('email'),
            iterator_to_array(
                ModelFactory::get(TestUserModel::class)
                    ->joinTo(ModelFactory::get(TestProfileModel::class))
                    ->select('users.email', ['profiles.firstname' => 'firstname'])
                    ->orderBy('users.email', $direction)
                    ->get()
            )
        );

        $this->assertSame(['jane@test.com', 'john@test.com'], $emails('asc'));

        $this->assertSame(['john@test.com', 'jane@test.com'], $emails('desc'));
    }

    public function testSleekLimitAndOffset(): void
    {
        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->limit(3)->orderBy('id', 'asc')->get();

        $this->assertCount(3, $events);

        $this->assertEquals(1, $events[0]->id);

        $eventsModel = new SleekDbal('events');

        $events = $eventsModel->orderBy('id', 'asc')->offset(1)->limit(3)->get();

        $this->assertCount(3, $events);

        $this->assertEquals(2, $events[0]->id);
    }
}
