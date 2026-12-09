<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Di;

use Quantum\Di\Exceptions\DiException;
use ReflectionException;
use ReflectionParameter;
use ReflectionUnionType;
use ReflectionNamedType;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionClass;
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

        if ($paramType instanceof ReflectionUnionType && !$param->isVariadic() && $this->isClassUnion($paramType)) {
            return $this->resolveUnionParameter($param, $paramType, $args);
        }

        $type = null;

        if ($paramType instanceof ReflectionNamedType) {
            $type = $paramType->getName();
        }

        if ($type !== null && $this->resolvable($type)) {
            return $this->resolveClass($type);
        }

        if ($type === 'array') {
            return $args;
        }

        if ($args !== []) {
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
     * Resolves a parameter whose union type has only classes, interfaces and null.
     * A passed argument is taken only when it fits the type, so it is never given to the wrong parameter.
     * @param array<mixed> $args
     * @return mixed
     * @throws DiException|ReflectionException
     */
    private function resolveUnionParameter(ReflectionParameter $param, ReflectionUnionType $type, array &$args)
    {
        if ($args !== [] && $this->fits($args[array_key_first($args)], $type)) {
            return array_shift($args);
        }

        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();
        }

        $candidates = $this->unionCandidates($type);

        if (count($candidates) === 1) {
            return $this->resolveClass($candidates[0]);
        }

        if ($type->allowsNull()) {
            return null;
        }

        if ($candidates !== []) {
            throw DiException::ambiguousParameter($param->getName(), $this->location($param), (string) $type, $candidates);
        }

        throw DiException::parameterNotResolvable($param->getName(), $this->location($param), (string) $type);
    }

    /**
     * Checks that every member of the union is a class, an interface or null
     */
    private function isClassUnion(ReflectionUnionType $type): bool
    {
        foreach ($type->getTypes() as $member) {
            if (!$member instanceof ReflectionNamedType) {
                return false;
            }

            if ($member->isBuiltin() && $member->getName() !== 'null') {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks if a passed argument fits the union type
     */
    private function fits(mixed $value, ReflectionUnionType $type): bool
    {
        if ($value === null) {
            return $type->allowsNull();
        }

        if (!is_object($value)) {
            return false;
        }

        foreach ($type->getTypes() as $member) {
            if ($member instanceof ReflectionNamedType && !$member->isBuiltin() && is_a($value, $member->getName())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lists the members of the union the container can resolve, in declaration order
     * @return array<string>
     */
    private function unionCandidates(ReflectionUnionType $type): array
    {
        $candidates = [];

        foreach ($type->getTypes() as $member) {
            if ($member instanceof ReflectionNamedType && !$member->isBuiltin() && $this->resolvable($member->getName())) {
                $candidates[] = $member->getName();
            }
        }

        return $candidates;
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
