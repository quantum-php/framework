<?php

namespace Quantum\Tests\Unit\Di;

use Quantum\Di\Exceptions\DiException;
use Quantum\Di\DiRegistry;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Config\Setup;
use Quantum\Http\Request;

class DiRegistryTest extends AppTestCase
{
    private DiRegistry $registry;

    public function setUp(): void
    {
        parent::setUp();
        $this->registry = new DiRegistry();
    }

    public function testRegisterDependency(): void
    {
        $this->registry->register(Setup::class);

        $this->assertTrue($this->registry->isRegistered(Setup::class));
        $this->assertSame(Setup::class, $this->registry->getConcrete(Setup::class));
    }

    public function testRegisterDependencies(): void
    {
        $this->registry->registerDependencies([
            \ArrayAccess::class => \ArrayObject::class,
            Setup::class => Setup::class,
        ]);

        $this->assertSame(\ArrayObject::class, $this->registry->getConcrete(\ArrayAccess::class));
        $this->assertSame(Setup::class, $this->registry->getConcrete(Setup::class));
    }

    public function testAttemptingToRegisterAlreadyRegisteredDependency(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The dependency `Quantum\Config\Setup` is already registered.');

        $this->registry->register(Setup::class);
        $this->registry->register(Setup::class);
    }

    public function testAttemptingToRegisterNonExistentClass(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The dependency `NonExistentClass` is not instantiable.');

        $this->registry->register('NonExistentClass');
    }

    public function testAttemptingToRegisterAbstractClass(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The dependency `Quantum\\App\\Exceptions\\BaseException` is not instantiable.');

        $this->registry->register(\Quantum\App\Exceptions\BaseException::class);
    }

    public function testAttemptingToRegisterNonExistentAbstract(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The dependency `NonExistentInterface` is not valid abstract class.');

        $this->registry->register(Request::class, 'NonExistentInterface');
    }

    public function testRegisterAcceptsConcreteOfItsInterfaceOrParentClass(): void
    {
        $this->registry->register(\ArrayIterator::class, \Countable::class);
        $this->registry->register(\RuntimeException::class, \Exception::class);

        $this->assertSame(\ArrayIterator::class, $this->registry->getConcrete(\Countable::class));
        $this->assertSame(\RuntimeException::class, $this->registry->getConcrete(\Exception::class));
    }

    public function testAttemptingToRegisterConcreteThatDoesNotImplementTheAbstract(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The `Quantum\Config\Setup` is not instance of `Countable`.');

        $this->registry->register(Setup::class, \Countable::class);
    }

    public function testAttemptingToRegisterConcreteThatDoesNotExtendTheAbstract(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The `Quantum\Config\Setup` is not instance of `Exception`.');

        $this->registry->register(Setup::class, \Exception::class);
    }

    public function testAttemptingToRegisterDependenciesWithWrongPair(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The `Quantum\Config\Setup` is not instance of `ArrayAccess`.');

        $this->registry->registerDependencies([
            \ArrayAccess::class => Setup::class,
        ]);
    }

    public function testGetConcreteThrowsForUnregisteredDependency(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessage('The dependency `Quantum\Config\Setup` is not registered.');

        $this->registry->getConcrete(Setup::class);
    }

    public function testResetClearsDependencies(): void
    {
        $this->registry->register(Setup::class);

        $this->assertTrue($this->registry->isRegistered(Setup::class));

        $this->registry->reset();

        $this->assertFalse($this->registry->isRegistered(Setup::class));
    }
}
