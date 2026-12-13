<?php

namespace Quantum\Tests\Unit\Lang\Enums;

use Quantum\Lang\Enums\LangType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class LangTypeTest extends TestCase
{
    public function testLangTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(LangType::class));
        $this->assertTrue(is_subclass_of(LangType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'FILE' => 'file',
            'DEEPL' => 'deepl',
            'GOOGLE_TRANSLATE' => 'google_translate',
        ], array_column(LangType::cases(), 'value', 'name'));
    }
}
