<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Di;

use Quantum\Di\Exceptions\DiException;
use ReflectionIntersectionType;
use ReflectionException;
use ReflectionParameter;
use ReflectionUnionType;
use ReflectionNamedType;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionClass;
use ReflectionType;
use Closure;

/**
 * DiContainer Class
 *
 * Instance-based dependency injection container.
 * Holds all dependency registrations and resolved instances for a single application execution.
 *
 * @package Quantum\Di
 */
class DiContainer
{
    private readonly DiRegistry $registry;

    /**
     * @var array<string, object>
     */
    private array $container = [];

    /**
     * @var array<string, bool>
     */
    private array $resolving = [];

    public function __construct(?DiRegistry $registry = null)
    {
        $this->registry = $registry ?? new DiRegistry();
    }

    /**
     * Register dependencies
     * @param array<string, mixed> $dependencies
     * @throws DiException
     */
    public function registerDependencies(array $dependencies): void
    {
        $this->registry->registerDependencies($dependencies);
    }

    /**
     * Registers new dependency
     * @throws DiException
     */
    public function register(string $concrete, ?string $abstract = null): void
    {
        $this->registry->register($concrete, $abstract);
    }

    /**
     * Checks if a dependency registered
     */
    public function isRegistered(string $abstract): bool
    {
        return $this->registry->isRegistered($abstract);
    }

    /**
     * Checks if an instance exists in the container
     */
    public function has(string $abstract): bool
    {
        return isset($this->container[$abstract]);
    }

    /**
     * Sets an instance into container
     * @template T of object
     * @param class-string<T> $abstract
     * @param T $instance
     * @throws DiException
     */
    public function set(string $abstract, object $instance, bool $override = true): void
    {
        if (!class_exists($abstract) && !interface_exists($abstract)) {
            throw DiException::invalidAbstractDependency($abstract);
        }

        if (!is_a($instance, $abstract)) {
            throw DiException::invalidAbstractDependency($abstract);
        }

        if (isset($this->container[$abstract])) {
            throw DiException::dependencyAlreadyRegistered($abstract);
        }

        if (!$override && $this->registry->isRegistered($abstract)) {
            throw DiException::dependencyAlreadyRegistered($abstract);
        }

        if (!$this->registry->isRegistered($abstract)) {
            $this->registry->register($instance::class, $abstract);
        }

        $this->container[$abstract] = $instance;
    }

    /**
     * Retrieves a shared instance of the given dependency.
     * @template T of object
     * @param class-string<T> $dependency
     * @param array<mixed> $args
     * @return T
     * @throws DiException|ReflectionException
     */
    public function get(string $dependency, array $args = [])
    {
        if (!$this->isRegistered($dependency)) {
            throw DiException::dependencyNotRegistered($dependency);
        }

        return $this->resolve($dependency, $args, true);
    }

    /**
     * Creates new instance of the given dependency.
     * @template T of object
     * @param class-string<T> $dependency
     * @param array<mixed> $args
     * @return T
     * @throws DiException|ReflectionException
     */
    public function create(string $dependency, array $args = [])
    {
        if (!$this->isRegistered($dependency)) {
            $this->register($dependency);
        }

        return $this->resolve($dependency, $args, false);
    }

    /**
     * Autowire callable parameters
     * @param array<mixed> $args
     * @return array<int, mixed>
     * @throws DiException|ReflectionException
     */
    public function autowire(callable $entry, array $args = []): array
    {
        if ($entry instanceof Closure) {
            $reflection = new ReflectionFunction($entry);
        } elseif (is_array($entry)) {
            [$target, $method] = $entry;
            $reflection = new ReflectionMethod($target, $method);
        } else {
            throw DiException::invalidCallable();
        }

        return $this->resolveParameters($reflection->getParameters(), $args);
    }

    public function reset(): void
    {
        $this->registry->reset();
        $this->resetContainer();
    }

    public function resetContainer(): void
    {
        $this->container = [];
        $this->resolving = [];
    }

    /**
     * Resolves the dependency
     * @param array<mixed> $args
     * @return mixed|object
     * @throws DiException|ReflectionException
     */
    private function resolve(string $abstract, array $args = [], bool $singleton = true)
    {
        $this->checkCircularDependency($abstract);
        $this->resolving[$abstract] = true;

        try {
            $concrete = $this->registry->getConcrete($abstract);

            if ($singleton) {
                $this->container[$abstract] ??= $this->instantiate($concrete, $args);
                return $this->container[$abstract];
            }

            return $this->instantiate($concrete, $args);

        } finally {
            unset($this->resolving[$abstract]);
        }
    }

    /**
     * Instantiates the dependency
     * @param class-string $concrete
     * @param array<mixed> $args
     * @return mixed
     * @throws ReflectionException|DiException
     */
    private function instantiate(string $concrete, array $args = [])
    {
        $class = new ReflectionClass($concrete);
        $constructor = $class->getConstructor();

        $params = $constructor
            ? $this->resolveParameters($constructor->getParameters(), $args)
            : [];

        return new $concrete(...$params);
    }

    /**
     * Resolve parameter list
     * @param array<ReflectionParameter> $parameters
     * @param array<mixed> $args
     * @return array<mixed>
     * @throws DiException|ReflectionException
     */
    private function resolveParameters(array $parameters, array &$args = []): array
    {
        $resolved = [];

        foreach ($parameters as $param) {
            $resolved[] = $this->resolveParameter($param, $args);
        }

        return $resolved;
    }

    /**
     * Resolve single parameter
     * @param array<mixed> $args
     * @return array|mixed|object|null
     * @throws DiException|ReflectionException
     */
    private function resolveParameter(ReflectionParameter $param, array &$args = [])
    {
        $paramType = $param->getType();

        $branches = $param->isVariadic() ? null : $this->classBranches($param, $paramType);

        if ($paramType !== null && $branches !== null) {
            return $this->resolveCompositeParameter($param, $paramType, $branches, $args);
        }

        $type = null;

        if ($paramType instanceof ReflectionNamedType) {
            $type = $paramType->isBuiltin()
                ? $paramType->getName()
                : $this->className($param, $paramType->getName());
        }

        if ($type !== null && $this->resolvable($type)) {
            return $this->passedObject($param, $type, $args) ?? $this->resolveClass($type);
        }

        if ($type === 'array') {
            return $args;
        }

        if ($args !== [] && $this->takesArgument($param, $args[array_key_first($args)])) {
            return array_shift($args);
        }

        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();
        }

        if ($paramType === null || $paramType->allowsNull() || $param->isVariadic()) {
            return null;
        }

        throw DiException::parameterNotResolvable($param->getName(), $this->location($param), (string) $paramType);
    }

    /**
     * Takes the next passed argument when it is an object of the class, so a passed object wins over the container.
     * A passed null does not: the container fills the parameter, and the null is left for the next one.
     * @param array<mixed> $args
     */
    private function passedObject(ReflectionParameter $param, string $class, array &$args): ?object
    {
        if ($args === [] || $param->isVariadic() || !$this->fits($args[array_key_first($args)], [[$class]], false)) {
            return null;
        }

        return array_shift($args);
    }

    /**
     * Checks if a parameter the container did not fill takes the passed argument.
     * A class or interface parameter takes only an object of that class, or null when allowed,
     * so a route value is never given to it; any other parameter takes the argument as it is.
     */
    private function takesArgument(ReflectionParameter $param, mixed $value): bool
    {
        $type = $param->getType();

        if (!$type instanceof ReflectionNamedType || $type->isBuiltin() || $param->isVariadic()) {
            return true;
        }

        $class = $this->className($param, $type->getName());

        return $this->fits($value, $class !== null ? [[$class]] : [], $type->allowsNull());
    }

    /**
     * Gives the class a type name stands for: `self` and `parent` are read from the declaring class
     */
    private function className(ReflectionParameter $param, string $name): ?string
    {
        if ($name === 'self') {
            return $param->getDeclaringClass()?->getName();
        }

        if ($name === 'parent') {
            $parent = $param->getDeclaringClass()?->getParentClass();

            return $parent instanceof ReflectionClass ? $parent->getName() : null;
        }

        return $name;
    }

    /**
     * Resolves a parameter whose union, intersection or DNF type has only classes, interfaces and null.
     * A passed argument is taken only when it fits the type, so it is never given to the wrong parameter.
     * Then the one class the container can resolve; several are refused, even when the type allows null.
     * The default value and null are used only when no class can be resolved.
     * @param array<array<string>> $branches
     * @param array<mixed> $args
     * @return mixed
     * @throws DiException|ReflectionException
     */
    private function resolveCompositeParameter(ReflectionParameter $param, ReflectionType $type, array $branches, array &$args)
    {
        if ($args !== [] && $this->fits($args[array_key_first($args)], $branches, $type->allowsNull())) {
            return array_shift($args);
        }

        $candidates = $this->candidates($branches);

        if (count($candidates) === 1) {
            return $this->resolveClass($candidates[0]);
        }

        if ($candidates !== []) {
            throw DiException::ambiguousParameter($param->getName(), $this->location($param), (string) $type, $candidates);
        }

        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();
        }

        if ($type->allowsNull()) {
            return null;
        }

        throw DiException::parameterNotResolvable($param->getName(), $this->location($param), (string) $type);
    }

    /**
     * Splits a union, intersection or DNF type into branches, each one the classes a value must all be.
     * Returns null for any other type, and for a type with a builtin member other than null.
     * `self` and `parent` become the class they stand for; PHP allows them only as union members.
     * @return array<array<string>>|null
     */
    private function classBranches(ReflectionParameter $param, ?ReflectionType $type): ?array
    {
        if ($type instanceof ReflectionIntersectionType) {
            return [$this->intersectionParts($type)];
        }

        if (!$type instanceof ReflectionUnionType) {
            return null;
        }

        $branches = [];

        foreach ($type->getTypes() as $member) {
            if ($member instanceof ReflectionIntersectionType) {
                $branches[] = $this->intersectionParts($member);
                continue;
            }

            if (!$member instanceof ReflectionNamedType || ($member->isBuiltin() && $member->getName() !== 'null')) {
                return null;
            }

            if (!$member->isBuiltin()) {
                $branches[] = [$this->className($param, $member->getName()) ?? $member->getName()];
            }
        }

        return $branches;
    }

    /**
     * @return array<string>
     */
    private function intersectionParts(ReflectionIntersectionType $type): array
    {
        $parts = [];

        foreach ($type->getTypes() as $part) {
            if ($part instanceof ReflectionNamedType) {
                $parts[] = $part->getName();
            }
        }

        return $parts;
    }

    /**
     * Checks if a passed argument fits the type: null when allowed, or an object of every class of a branch
     * @param array<array<string>> $branches
     */
    private function fits(mixed $value, array $branches, bool $allowsNull): bool
    {
        if ($value === null) {
            return $allowsNull;
        }

        if (!is_object($value)) {
            return false;
        }

        foreach ($branches as $branch) {
            if ($this->satisfies($value::class, $branch)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lists the classes the container can resolve to a value of a whole branch, in declaration order.
     * Nothing is built or registered: a registered class is checked through its concrete class.
     * @param array<array<string>> $branches
     * @return array<string>
     */
    private function candidates(array $branches): array
    {
        $candidates = [];

        foreach ($branches as $branch) {
            foreach ($branch as $class) {
                if ($this->resolvable($class) && $this->satisfies($this->concreteOf($class), $branch)) {
                    $candidates[] = $class;
                }
            }
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Checks that the class is every class of the branch
     * @param array<string> $branch
     */
    private function satisfies(string $class, array $branch): bool
    {
        foreach ($branch as $part) {
            if (!is_a($class, $part, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The class of the object the container gives for the given class: the shared instance when one exists,
     * since set() may hold another class than the registered one, otherwise the class it builds
     */
    private function concreteOf(string $class): string
    {
        if (isset($this->container[$class])) {
            return $this->container[$class]::class;
        }

        return $this->registry->isRegistered($class)
            ? $this->registry->getConcrete($class)
            : $class;
    }

    /**
     * Checks if the container can resolve the class: it is registered or instantiable
     */
    private function resolvable(string $class): bool
    {
        return $this->registry->isRegistered($class) || $this->instantiable($class);
    }

    /**
     * Resolves a class: the shared instance when registered, otherwise a new one
     * @return mixed
     * @throws DiException|ReflectionException
     */
    private function resolveClass(string $class)
    {
        /** @var class-string $class */
        return $this->registry->isRegistered($class)
            ? $this->get($class)
            : $this->create($class);
    }

    /**
     * Names the method or closure that declares the parameter
     */
    private function location(ReflectionParameter $param): string
    {
        $function = $param->getDeclaringFunction()->getName();

        if (str_contains($function, '{closure')) {
            $function = '{closure}';
        }

        $class = $param->getDeclaringClass();

        return $class !== null ? $class->getName() . '::' . $function : $function;
    }

    /**
     * Checks if the class is instantiable
     */
    private function instantiable(string $class): bool
    {
        return class_exists($class)
            && (new ReflectionClass($class))->isInstantiable();
    }

    /**
     * @throws DiException
     */
    private function checkCircularDependency(string $abstract): void
    {
        if (isset($this->resolving[$abstract])) {
            $chain = implode(' -> ', array_keys($this->resolving)) . ' -> ' . $abstract;
            throw DiException::circularDependency($chain);
        }
    }
}
