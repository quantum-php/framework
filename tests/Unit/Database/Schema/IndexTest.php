<?php

namespace Quantum\Tests\Unit\Database\Schema;

use Quantum\Database\Schemas\Index;
use Quantum\Database\Enums\Key;
use PHPUnit\Framework\TestCase;

class IndexTest extends TestCase
{
    public function testIndexKeepsItsTypeColumnsAndName(): void
    {
        $index = new Index(Key::UNIQUE, ['email'], 'users_email_unique');

        $this->assertSame(Key::UNIQUE, $index->getType());
        $this->assertSame(['email'], $index->getColumns());
        $this->assertSame('users_email_unique', $index->getName());
    }

    public function testPrimaryKeyHasNoName(): void
    {
        $this->assertNull((new Index(Key::PRIMARY, ['id']))->getName());
    }
}
