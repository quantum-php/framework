<?php

namespace Quantum\Tests\Unit\Http\Enums;

use Quantum\Http\Enums\ContentType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class ContentTypeTest extends TestCase
{
    public function testContentTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(ContentType::class));
        $this->assertTrue(is_subclass_of(ContentType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'HTML' => 'text/html',
            'XML' => 'application/xml',
            'JSON' => 'application/json',
            'JSONP' => 'application/javascript',
            'FORM_DATA' => 'multipart/form-data',
            'URL_ENCODED' => 'application/x-www-form-urlencoded',
            'OCTET_STREAM' => 'application/octet-stream',
        ], array_column(ContentType::cases(), 'value', 'name'));
    }
}
