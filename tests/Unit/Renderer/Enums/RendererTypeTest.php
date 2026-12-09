<?php

namespace Quantum\Tests\Unit\Renderer\Enums;

use Quantum\Renderer\Enums\RendererType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class RendererTypeTest extends TestCase
{
    public function testRendererTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(RendererType::class));
        $this->assertTrue(is_subclass_of(RendererType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'HTML' => 'html',
            'TWIG' => 'twig',
        ], array_column(RendererType::cases(), 'value', 'name'));
    }
}
