<?php

namespace Quantum\Tests\Unit\Database\Enums;

use Quantum\Database\Enums\Type;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class TypeTest extends TestCase
{
    public function testTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(Type::class));
        $this->assertTrue(is_subclass_of(Type::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'INT' => 'int',
            'TINYINT' => 'tinyint',
            'SMALLINT' => 'smallint',
            'MEDIUMINT' => 'mediumint',
            'BIGINT' => 'bigint',
            'FLOAT' => 'float',
            'DOUBLE' => 'double',
            'DECIMAL' => 'decimal',
            'BOOL' => 'bool',
            'CHAR' => 'char',
            'VARCHAR' => 'varchar',
            'TINYTEXT' => 'tinytext',
            'TEXT' => 'text',
            'MEDIUMTEXT' => 'mediumtext',
            'LONGTEXT' => 'longtext',
            'BINARY' => 'binary',
            'VARBINARY' => 'varbinary',
            'BLOB' => 'blob',
            'ENUM' => 'enum',
            'DATE' => 'date',
            'DATETIME' => 'datetime',
            'TIME' => 'time',
            'TIMESTAMP' => 'timestamp',
            'YEAR' => 'year',
            'JSON' => 'json',
            'GEOMETRY' => 'geometry',
        ], array_column(Type::cases(), 'value', 'name'));
    }
}
