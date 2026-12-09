<?php

namespace Quantum\Tests\Unit\Paginator\Enums;

use Quantum\Paginator\Enums\PaginatorType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class PaginatorTypeTest extends TestCase
{
    public function testPaginatorTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(PaginatorType::class));
        $this->assertTrue(is_subclass_of(PaginatorType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'ARRAY' => 'array',
            'MODEL' => 'model',
        ], array_column(PaginatorType::cases(), 'value', 'name'));
    }
}
