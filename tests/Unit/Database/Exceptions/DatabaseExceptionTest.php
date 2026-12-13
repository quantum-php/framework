<?php

namespace Quantum\Tests\Unit\Database\Exceptions;

use Quantum\Database\Exceptions\DatabaseException;
use Quantum\Tests\Unit\AppTestCase;

class DatabaseExceptionTest extends AppTestCase
{
    public function testIncorrectConfig(): void
    {
        $exception = DatabaseException::incorrectConfig();

        $this->assertInstanceOf(DatabaseException::class, $exception);
        $this->assertSame('The structure of config is not correct', $exception->getMessage());
        $this->assertSame(E_ERROR, $exception->getCode());
    }

    public function testOperatorNotSupported(): void
    {
        $exception = DatabaseException::operatorNotSupported('foo');

        $this->assertInstanceOf(DatabaseException::class, $exception);
        $this->assertSame('The operator `foo` is not supported', $exception->getMessage());
        $this->assertSame(E_WARNING, $exception->getCode());
    }

    public function testArrayValueNotSupported(): void
    {
        $exception = DatabaseException::arrayValueNotSupported('=');

        $this->assertInstanceOf(DatabaseException::class, $exception);
        $this->assertSame('An array value is supported only with the `IN` and `NOT IN` operators, not with `=`', $exception->getMessage());
        $this->assertSame(E_WARNING, $exception->getCode());
    }

    public function testExpressionNotSupported(): void
    {
        $exception = DatabaseException::expressionNotSupported('SleekDB');

        $this->assertInstanceOf(DatabaseException::class, $exception);
        $this->assertSame('Expressions are not supported by the SleekDB adapter', $exception->getMessage());
        $this->assertSame(E_WARNING, $exception->getCode());
    }

    public function testInvalidColumnName(): void
    {
        $exception = DatabaseException::invalidColumnName('a b');

        $this->assertInstanceOf(DatabaseException::class, $exception);
        $this->assertSame('The column name `a b` is not valid', $exception->getMessage());
        $this->assertSame(E_WARNING, $exception->getCode());
    }

    public function testTableAlreadyExists(): void
    {
        $exception = DatabaseException::tableAlreadyExists('users');

        $this->assertInstanceOf(DatabaseException::class, $exception);
        $this->assertSame('The table `users` is already exists', $exception->getMessage());
        $this->assertSame(E_ERROR, $exception->getCode());
    }

    public function testTableDoesNotExists(): void
    {
        $exception = DatabaseException::tableDoesNotExists('users');

        $this->assertInstanceOf(DatabaseException::class, $exception);
        $this->assertSame('The table `users` does not exists', $exception->getMessage());
        $this->assertSame(E_ERROR, $exception->getCode());
    }
}
