<?php

namespace Quantum\Tests\Unit\Di\Fixtures {

    interface ReaderInterface
    {
    }

    interface WriterInterface
    {
    }

    interface UnboundInterface
    {
    }

    abstract class AbstractHandler
    {
    }

    class Logger
    {
    }

    class Mailer
    {
    }

    class FileStream implements ReaderInterface, WriterInterface
    {
    }

    class ReadOnlyStream implements ReaderInterface
    {
    }

    enum Status: string
    {
        case Active = 'active';
    }

    class LoggerConsumer
    {
        public function __construct(public Logger $logger, public string $name = 'default')
        {
        }
    }

    class UnboundConsumer
    {
        public function __construct(public UnboundInterface $unbound)
        {
        }
    }

    class UnionConsumer
    {
        public function __construct(public ReaderInterface|UnboundInterface $reader)
        {
        }
    }

    abstract class Node
    {
        public function link(self $other): void
        {
        }

        public function chain(self|UnboundInterface $next): void
        {
        }
    }

    class ChildNode extends Node
    {
        public function attach(parent $node): void
        {
        }

        public function follow(self|UnboundInterface $next): void
        {
        }

        public function adopt(parent|UnboundInterface $node): void
        {
        }

        public function merge(self $other): void
        {
        }
    }
}

namespace Quantum\Tests\Unit\Di {

    use Quantum\Tests\Unit\Di\Fixtures\UnboundInterface;
    use Quantum\Tests\Unit\Di\Fixtures\AbstractHandler;
    use Quantum\Tests\Unit\Di\Fixtures\ReaderInterface;
    use Quantum\Tests\Unit\Di\Fixtures\WriterInterface;
    use Quantum\Tests\Unit\Di\Fixtures\UnboundConsumer;
    use Quantum\Tests\Unit\Di\Fixtures\LoggerConsumer;
    use Quantum\Tests\Unit\Di\Fixtures\ReadOnlyStream;
    use Quantum\Tests\Unit\Di\Fixtures\UnionConsumer;
    use Quantum\Tests\Unit\Di\Fixtures\FileStream;
    use Quantum\Tests\Unit\Di\Fixtures\ChildNode;
    use Quantum\Tests\Unit\Di\Fixtures\Status;
    use Quantum\Tests\Unit\Di\Fixtures\Mailer;
    use Quantum\Tests\Unit\Di\Fixtures\Logger;
    use Quantum\Tests\Unit\Di\Fixtures\Node;
    use Quantum\Di\Exceptions\DiException;
    use Quantum\Tests\Unit\AppTestCase;
    use Quantum\Di\DiContainer;

    class DiContainerParameterResolutionTest extends AppTestCase
    {
        private DiContainer $container;

        public function setUp(): void
        {
            parent::setUp();
            $this->container = new DiContainer();
        }

        public function testRegisteredClassParameterGetsTheSharedInstance(): void
        {
            $this->container->register(Logger::class);

            [$first] = $this->container->autowire(fn (Logger $logger) => $logger);
            [$second] = $this->container->autowire(fn (Logger $logger) => $logger);

            $this->assertInstanceOf(Logger::class, $first);
            $this->assertSame($first, $second);
            $this->assertSame($first, $this->container->get(Logger::class));
        }

        public function testUnregisteredClassParameterIsBuiltFreshFirstThenShared(): void
        {
            [$first] = $this->container->autowire(fn (Logger $logger) => $logger);

            $this->assertInstanceOf(Logger::class, $first);
            $this->assertTrue($this->container->isRegistered(Logger::class));
            $this->assertFalse($this->container->has(Logger::class));

            [$second] = $this->container->autowire(fn (Logger $logger) => $logger);
            [$third] = $this->container->autowire(fn (Logger $logger) => $logger);

            $this->assertNotSame($first, $second);
            $this->assertSame($second, $third);
        }

        public function testInterfaceParameterGetsItsRegisteredConcrete(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            [$reader] = $this->container->autowire(fn (ReaderInterface $reader) => $reader);

            $this->assertInstanceOf(FileStream::class, $reader);
        }

        public function testConstructorParametersAreResolved(): void
        {
            $consumer = $this->container->create(LoggerConsumer::class);

            $this->assertInstanceOf(Logger::class, $consumer->logger);
            $this->assertSame('default', $consumer->name);
        }

        public function testNullableUnresolvableParameterGetsNull(): void
        {
            $params = $this->container->autowire(
                fn (?UnboundInterface $unbound, ?AbstractHandler $handler) => null
            );

            $this->assertSame([null, null], $params);
        }

        public function testUntypedParameterWithoutArgumentGetsNull(): void
        {
            $params = $this->container->autowire(fn ($value) => $value);

            $this->assertSame([null], $params);
        }

        public function testDefaultValueIsUsedWhenNothingElseResolves(): void
        {
            $params = $this->container->autowire(
                fn (string $name = 'guest', ?UnboundInterface $unbound = null) => null
            );

            $this->assertSame(['guest', null], $params);
        }

        public function testResolvableClassParameterTakesTheContainerBeforeItsDefault(): void
        {
            [$logger] = $this->container->autowire(fn (?Logger $logger = null) => $logger);

            $this->assertInstanceOf(Logger::class, $logger);
        }

        public function testArrayParameterGetsAllArgumentsWithoutConsumingThem(): void
        {
            $params = $this->container->autowire(
                fn (array $all, $first) => null,
                ['id' => 5, 'slug' => 'post']
            );

            $this->assertSame([['id' => 5, 'slug' => 'post'], 5], $params);
        }

        public function testRouteParametersFollowContainerResolvedParameters(): void
        {
            $params = $this->container->autowire(
                fn (Logger $logger, string $id, string $slug) => null,
                ['id' => '5', 'slug' => 'post']
            );

            $this->assertInstanceOf(Logger::class, $params[0]);
            $this->assertSame(['5', 'post'], array_slice($params, 1));
        }

        public function testEnumParameterTakesAPassedCase(): void
        {
            $params = $this->container->autowire(fn (Status $status) => null, [Status::Active]);

            $this->assertSame([Status::Active], $params);
        }

        public function testEnumParameterDoesNotTakeAString(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$status` of `' . self::class . '::{closure}` with the type `' . Status::class . '` cannot be resolved.'
            );

            $this->container->autowire(fn (Status $status) => null, ['status' => 'active']);
        }

        public function testUnresolvableClassParameterTakesAPassedObjectThatFits(): void
        {
            $unbound = new class () implements UnboundInterface {};

            $params = $this->container->autowire(fn (UnboundInterface $unbound, $next) => null, [$unbound, 'x']);

            $this->assertSame([$unbound, 'x'], $params);
        }

        public function testUnresolvableClassParameterLeavesARouteParameterAndNamesItself(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$unbound` of `' . self::class . '::{closure}` with the type `'
                . UnboundInterface::class . '` cannot be resolved.'
            );

            $this->container->autowire(fn (UnboundInterface $unbound, string $postUuid) => null, ['postUuid' => 'abc-123']);
        }

        public function testNullableUnresolvableClassParameterLeavesRouteParametersInLine(): void
        {
            $params = $this->container->autowire(
                fn (?UnboundInterface $unbound, string $postUuid) => null,
                ['postUuid' => 'abc-123']
            );

            $this->assertSame([null, 'abc-123'], $params);
        }

        public function testNullableUnresolvableClassParameterTakesAPassedNull(): void
        {
            $params = $this->container->autowire(fn (?UnboundInterface $unbound, $next) => null, [null, 'x']);

            $this->assertSame([null, 'x'], $params);
        }

        public function testResolvableClassParameterTakesAPassedObjectThatFits(): void
        {
            $mine = new Logger();

            $params = $this->container->autowire(fn (Logger $logger, $next) => null, [$mine]);

            $this->assertSame([$mine, null], $params);
        }

        public function testRegisteredInterfaceParameterTakesAPassedObjectThatFits(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);
            $mine = new ReadOnlyStream();

            $this->assertSame([$mine], $this->container->autowire(fn (ReaderInterface $reader) => null, [$mine]));
            $this->assertFalse($this->container->has(ReaderInterface::class));
        }

        public function testConstructorTakesAPassedObjectOverTheContainer(): void
        {
            $mine = new Logger();

            $consumer = $this->container->create(LoggerConsumer::class, [$mine, 'custom']);

            $this->assertSame($mine, $consumer->logger);
            $this->assertSame('custom', $consumer->name);
        }

        public function testResolvableClassParameterLeavesAnObjectThatDoesNotFit(): void
        {
            $mailer = new Mailer();

            $params = $this->container->autowire(fn (Logger $logger, $next) => null, [$mailer]);

            $this->assertInstanceOf(Logger::class, $params[0]);
            $this->assertSame($mailer, $params[1]);
        }

        public function testResolvableClassParameterLeavesAPassedNull(): void
        {
            $params = $this->container->autowire(fn (?Logger $logger, $next) => null, [null, 'x']);

            $this->assertInstanceOf(Logger::class, $params[0]);
            $this->assertNull($params[1]);
        }

        public function testSelfAndParentParametersTakeAFittingObject(): void
        {
            $node = new ChildNode();

            $this->assertSame([$node], $this->container->autowire([new ChildNode(), 'link'], [$node]));
            $this->assertSame([$node], $this->container->autowire([new ChildNode(), 'attach'], [$node]));
        }

        public function testSelfParameterDoesNotTakeAString(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage('The parameter `$other` of `' . Node::class . '::link` with the type `self` cannot be resolved.');

            $this->container->autowire([new ChildNode(), 'link'], ['abc-123']);
        }

        public function testSelfParameterIsResolvedFromARegistration(): void
        {
            $this->container->register(ChildNode::class, Node::class);

            [$other] = $this->container->autowire([new ChildNode(), 'link']);

            $this->assertInstanceOf(ChildNode::class, $other);
            $this->assertSame($other, $this->container->get(Node::class));
        }

        public function testParentParameterIsResolvedFromARegistration(): void
        {
            $this->container->register(ChildNode::class, Node::class);

            [$node] = $this->container->autowire([new ChildNode(), 'attach']);

            $this->assertSame($node, $this->container->get(Node::class));
        }

        public function testSelfParameterOfAnInstantiableClassIsBuilt(): void
        {
            [$other] = $this->container->autowire([new ChildNode(), 'merge']);

            $this->assertInstanceOf(ChildNode::class, $other);
        }

        public function testSelfParameterTakesAPassedObjectOverARegistration(): void
        {
            $this->container->register(ChildNode::class, Node::class);
            $mine = new ChildNode();

            $this->assertSame([$mine], $this->container->autowire([new ChildNode(), 'link'], [$mine]));
        }

        public function testSelfInAUnionTakesAFittingObject(): void
        {
            $node = new ChildNode();

            $this->assertSame([$node], $this->container->autowire([new ChildNode(), 'chain'], [$node]));
        }

        public function testParentInAUnionTakesAFittingObject(): void
        {
            $node = new ChildNode();

            $this->assertSame([$node], $this->container->autowire([new ChildNode(), 'adopt'], [$node]));
        }

        public function testSelfInAUnionIsResolvedFromTheContainer(): void
        {
            $params = $this->container->autowire([new ChildNode(), 'follow']);

            $this->assertInstanceOf(ChildNode::class, $params[0]);
        }

        public function testSelfInAUnionDoesNotTakeAString(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage('The parameter `$next` of `' . Node::class . '::chain`');

            $this->container->autowire([new ChildNode(), 'chain'], ['abc-123']);
        }

        public function testUntypedAndScalarParametersStillTakeAnyArgument(): void
        {
            $params = $this->container->autowire(fn ($any, string $text, int|string $id) => null, [['a'], '5', '7']);

            $this->assertSame([['a'], '5', '7'], $params);
        }

        public function testVariadicParameterTakesOneArgumentOrNull(): void
        {
            $this->assertSame(['a'], $this->container->autowire(fn (string ...$parts) => null, ['a', 'b']));
            $this->assertSame([null], $this->container->autowire(fn (...$rest) => null));
        }

        public function testBuiltinUnionTakesThePassedArgument(): void
        {
            $this->container->register(Logger::class);

            $params = $this->container->autowire(
                fn (int|string $id, int|Logger $slug) => null,
                ['id' => '5', 'slug' => 'post']
            );

            $this->assertSame(['5', 'post'], $params);
        }

        public function testClassUnionTakesThePassedArgument(): void
        {
            $this->container->register(Logger::class);
            $mailer = new Mailer();

            $params = $this->container->autowire(fn (Logger|Mailer $service) => null, [$mailer]);

            $this->assertSame([$mailer], $params);
        }

        public function testUnionWithDefaultTakesTheContainerBeforeTheDefault(): void
        {
            [$logger] = $this->container->autowire(fn (Logger|UnboundInterface|null $logger = null) => null);

            $this->assertInstanceOf(Logger::class, $logger);
        }

        public function testUnionWithDefaultTakesTheDefaultWhenNoMemberCanBeResolved(): void
        {
            $params = $this->container->autowire(fn (UnboundInterface|ReaderInterface|null $reader = null) => null);

            $this->assertSame([null], $params);
        }

        public function testUnionWithDefaultAndSeveralResolvableMembersThrows(): void
        {
            $this->container->register(Logger::class);

            $this->expectException(DiException::class);
            $this->expectExceptionMessage('matches more than one dependency: `' . Logger::class . ', ' . Mailer::class . '`.');

            $this->container->autowire(fn (Logger|Mailer|null $service = null) => null);
        }

        public function testNullableUnionOfTwoResolvableClassesThrows(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'with the type `' . Logger::class . '|' . Mailer::class . '|null` matches more than one dependency: `'
                . Logger::class . ', ' . Mailer::class . '`.'
            );

            $this->container->autowire(fn (Logger|Mailer|null $service) => null);
        }

        public function testIntersectionTakesThePassedArgument(): void
        {
            $stream = new FileStream();

            $params = $this->container->autowire(fn (ReaderInterface&WriterInterface $stream) => null, [$stream]);

            $this->assertSame([$stream], $params);
        }

        public function testRequiredConstructorParameterThatCannotBeResolvedThrows(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$unbound` of `' . UnboundConsumer::class . '::__construct` with the type `'
                . UnboundInterface::class . '` cannot be resolved.'
            );

            $this->container->create(UnboundConsumer::class);
        }

        public function testRequiredClosureParameterThatCannotBeResolvedThrows(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$handler` of `' . self::class . '::{closure}` with the type `'
                . AbstractHandler::class . '` cannot be resolved.'
            );

            $this->container->autowire(fn (AbstractHandler $handler) => null);
        }

        public function testRequiredBuiltinParameterWithoutArgumentThrows(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$slug` of `' . self::class . '::{closure}` with the type `string` cannot be resolved.'
            );

            $this->container->autowire(fn (string $id, string $slug) => null, ['id' => '5']);
        }

        public function testMethodParameterThatCannotBeResolvedNamesTheMethod(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$unbound` of `' . self::class . '::actionWithUnbound` with the type `'
                . UnboundInterface::class . '` cannot be resolved.'
            );

            $this->container->autowire(\Closure::fromCallable([$this, 'actionWithUnbound']));
        }

        public function actionWithUnbound(UnboundInterface $unbound): void
        {
        }

        public function testUnionWithOneRegisteredMemberGetsIt(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            [$reader] = $this->container->autowire(fn (UnboundInterface|ReaderInterface $reader) => null);

            $this->assertInstanceOf(FileStream::class, $reader);
            $this->assertSame($reader, $this->container->get(ReaderInterface::class));
        }

        public function testUnionWithOneInstantiableMemberIsResolvedLikeANamedType(): void
        {
            [$logger] = $this->container->autowire(fn (Logger|UnboundInterface $logger) => null);

            $this->assertInstanceOf(Logger::class, $logger);
            $this->assertTrue($this->container->isRegistered(Logger::class));
            $this->assertFalse($this->container->has(Logger::class));
        }

        public function testNullableUnionWithOneResolvableMemberGetsIt(): void
        {
            [$logger] = $this->container->autowire(fn (Logger|UnboundInterface|null $logger) => null);

            $this->assertInstanceOf(Logger::class, $logger);
        }

        public function testConstructorUnionParameterIsResolved(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            $consumer = $this->container->create(UnionConsumer::class);

            $this->assertInstanceOf(FileStream::class, $consumer->reader);
        }

        public function testUnionLeavesRouteParametersInLine(): void
        {
            $params = $this->container->autowire(
                fn (Logger|UnboundInterface $logger, string $id) => null,
                ['id' => '5']
            );

            $this->assertInstanceOf(Logger::class, $params[0]);
            $this->assertSame('5', $params[1]);
        }

        public function testUnionTakesAPassedNullWhenNullable(): void
        {
            $this->container->register(Logger::class);

            $params = $this->container->autowire(fn (Logger|Mailer|null $service) => null, [null]);

            $this->assertSame([null], $params);
        }

        public function testUnionWithSeveralResolvableMembersThrows(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$service` of `' . self::class . '::{closure}` with the type `'
                . Logger::class . '|' . Mailer::class . '` matches more than one dependency: `'
                . Logger::class . ', ' . Mailer::class . '`.'
            );

            $this->container->autowire(fn (Logger|Mailer $service) => null);
        }

        public function testNullableUnionWithSeveralResolvableMembersThrowsBeforeRouteParameters(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage('The parameter `$service` of `' . self::class . '::{closure}`');

            $this->container->autowire(
                fn (Logger|Mailer|null $service, string $id) => null,
                ['id' => '5']
            );
        }

        public function testIntersectionWithDefaultTakesTheContainerBeforeTheDefault(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            [$stream] = $this->container->autowire(fn ((ReaderInterface&WriterInterface)|null $stream = null) => null);

            $this->assertInstanceOf(FileStream::class, $stream);
        }

        public function testUnionWithoutResolvableMemberThrows(): void
        {
            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$reader` of `' . self::class . '::{closure}` with the type `'
                . UnboundInterface::class . '|' . ReaderInterface::class . '` cannot be resolved.'
            );

            $this->container->autowire(fn (UnboundInterface|ReaderInterface $reader) => null, ['id' => '5']);
        }

        public function testUnionDoesNotResolveAMemberThatOnlyFitsByName(): void
        {
            $this->expectException(DiException::class);

            $this->container->autowire(fn (UnboundInterface|AbstractHandler $handler) => null);
        }

        public function testIntersectionGetsARegisteredClassThatSatisfiesEveryPart(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            [$stream] = $this->container->autowire(fn (ReaderInterface&WriterInterface $stream) => null);

            $this->assertInstanceOf(FileStream::class, $stream);
            $this->assertSame($stream, $this->container->get(ReaderInterface::class));
        }

        public function testIntersectionChecksTheSetInstanceOverTheRegisteredClass(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);
            $this->container->set(ReaderInterface::class, new ReadOnlyStream());

            $this->expectException(DiException::class);
            $this->expectExceptionMessage('cannot be resolved');

            $this->container->autowire(fn (ReaderInterface&WriterInterface $stream) => null);
        }

        public function testIntersectionGetsASetInstanceThatSatisfiesEveryPart(): void
        {
            $stream = new FileStream();

            $this->container->register(ReadOnlyStream::class, ReaderInterface::class);
            $this->container->set(ReaderInterface::class, $stream);

            $this->assertSame([$stream], $this->container->autowire(fn (ReaderInterface&WriterInterface $stream) => null));
        }

        public function testIntersectionGetsAnInstantiableClassPart(): void
        {
            [$stream] = $this->container->autowire(fn (FileStream&WriterInterface $stream) => null);

            $this->assertInstanceOf(FileStream::class, $stream);
        }

        public function testIntersectionDoesNotUseAClassThatSatisfiesOnlyOnePart(): void
        {
            $this->container->register(ReadOnlyStream::class, ReaderInterface::class);

            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'The parameter `$stream` of `' . self::class . '::{closure}` with the type `'
                . ReaderInterface::class . '&' . WriterInterface::class . '` cannot be resolved.'
            );

            $this->container->autowire(fn (ReaderInterface&WriterInterface $stream) => null);
        }

        public function testRejectedIntersectionCandidateIsNotRegistered(): void
        {
            try {
                $this->container->autowire(fn (Logger&WriterInterface $stream) => null);
                $this->fail('A DiException was expected.');
            } catch (DiException) {
                $this->assertFalse($this->container->isRegistered(Logger::class));
                $this->assertFalse($this->container->has(Logger::class));
            }
        }

        public function testIntersectionWithEveryPartRegisteredThrows(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);
            $this->container->register(FileStream::class, WriterInterface::class);

            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'matches more than one dependency: `' . ReaderInterface::class . ', ' . WriterInterface::class . '`.'
            );

            $this->container->autowire(fn (ReaderInterface&WriterInterface $stream) => null);
        }

        public function testIntersectionDoesNotTakeAnArgumentThatSatisfiesOnlyOnePart(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            $params = $this->container->autowire(
                fn (ReaderInterface&WriterInterface $stream, $next) => null,
                [new ReadOnlyStream()]
            );

            $this->assertInstanceOf(FileStream::class, $params[0]);
            $this->assertInstanceOf(ReadOnlyStream::class, $params[1]);
        }

        public function testIntersectionLeavesRouteParametersInLine(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            $params = $this->container->autowire(
                fn (ReaderInterface&WriterInterface $stream, string $id) => null,
                ['id' => '5']
            );

            $this->assertInstanceOf(FileStream::class, $params[0]);
            $this->assertSame('5', $params[1]);
        }

        public function testNullableIntersectionGetsTheResolvedClass(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            [$stream] = $this->container->autowire(fn ((ReaderInterface&WriterInterface)|null $stream) => null);

            $this->assertInstanceOf(FileStream::class, $stream);
        }

        public function testNullableIntersectionWithoutCandidateGetsNull(): void
        {
            $this->container->register(ReadOnlyStream::class, ReaderInterface::class);

            $params = $this->container->autowire(fn ((ReaderInterface&WriterInterface)|null $stream) => null);

            $this->assertSame([null], $params);
        }

        public function testDnfTypeGetsItsOnlyResolvableBranch(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            [$stream] = $this->container->autowire(
                fn ((ReaderInterface&WriterInterface)|UnboundInterface $stream) => null
            );

            $this->assertInstanceOf(FileStream::class, $stream);
        }

        public function testDnfTypeWithSeveralResolvableBranchesThrows(): void
        {
            $this->container->register(FileStream::class, ReaderInterface::class);

            $this->expectException(DiException::class);
            $this->expectExceptionMessage(
                'matches more than one dependency: `' . ReaderInterface::class . ', ' . Logger::class . '`.'
            );

            $this->container->autowire(fn ((ReaderInterface&WriterInterface)|Logger $service) => null);
        }
    }
}
