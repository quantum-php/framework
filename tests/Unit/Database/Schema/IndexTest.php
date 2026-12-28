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

    public function testDefaultNameIsTableColumnsAndType(): void
    {
        $this->assertSame('users_email_unique', Index::defaultName('users', Key::UNIQUE, ['email']));
        $this->assertSame('posts_user_id_created_at_index', Index::defaultName('posts', Key::INDEX, ['user_id', 'created_at']));
    }

    public function testLongDefaultNameIsShortenedTo63Bytes(): void
    {
        $fullName = 'customer_subscription_billing_events_external_reference_id_unique';

        $name = Index::defaultName('customer_subscription_billing_events', Key::UNIQUE, ['external_reference_id']);

        $this->assertSame(63, strlen($name));
        $this->assertSame(substr($fullName, 0, 54) . '_' . substr(sha1($fullName), 0, 8), $name);
    }

    public function testLongDefaultNameIsNotCutInsideACharacter(): void
    {
        $name = Index::defaultName('a' . str_repeat('ü', 40), Key::INDEX, ['title']);

        $this->assertTrue(mb_check_encoding($name, 'UTF-8'));
        $this->assertLessThanOrEqual(63, strlen($name));
    }
}
