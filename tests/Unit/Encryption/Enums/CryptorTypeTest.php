<?php

namespace Quantum\Tests\Unit\Encryption\Enums;

use Quantum\Encryption\Enums\CryptorType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class CryptorTypeTest extends TestCase
{
    public function testCryptorTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(CryptorType::class));
        $this->assertTrue(is_subclass_of(CryptorType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'SYMMETRIC' => 'symmetric',
            'ASYMMETRIC' => 'asymmetric',
        ], array_column(CryptorType::cases(), 'value', 'name'));
    }
}
