<?php

namespace Quantum\Tests\Unit\Database;

use Quantum\Database\Expression;
use PHPUnit\Framework\TestCase;

class ExpressionTest extends TestCase
{
    public function testExpressionKeepsTheSql(): void
    {
        $expression = new Expression('NOW()');

        $this->assertSame('NOW()', $expression->getExpression());
    }
}
