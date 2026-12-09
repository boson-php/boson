<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

use Boson\Component\WeakType\Exception\ObjectReleasedException;

/**
 * The closure, which refers to its bound object (`$this`) weakly, so it
 * does not keep the object alive.
 *
 * ```
 * $closure = WeakClosure::from(function (): void {
 *     $this->close();
 * });
 *
 * $closure(); // calls $this->close()
 * ```
 *
 * After the object is released, the call of the closure fails.
 *
 * ```
 * $closure = WeakClosure::from($window->close(...));
 *
 * unset($window);
 *
 * $closure(); // ObjectReleasedException
 * ```
 *
 * The closure is called in the scope it is declared in, so it has access
 * to the private and protected members of this scope.
 *
 * Note: Only the bound object is referenced weakly. The variables captured
 *       by the `use` keep their values alive, including the bound object
 *       captured explicitly.
 *
 * ```
 * WeakClosure::from(function () use ($window): void { ... }); // $window is kept
 * ```
 *
 * Note: The arguments and the result are passed by value, so a closure
 *       with the by-reference parameters or result cannot be converted.
 *
 * @template-covariant TClosure of \Closure = \Closure
 */
final readonly class WeakClosure
{
    /**
     * The weak reference to the bound object, or {@see null} in case of
     * the closure has no bound object.
     *
     * @var \WeakReference<object>|null
     */
    private ?\WeakReference $object;

    /**
     * The type of the bound object, used for the error message.
     */
    private string $type;

    private function __construct(
        /**
         * The original closure in case of it has no bound object, or the
         * closure, which receives the bound object as the first argument
         * instead of the `$this`.
         */
        private \Closure $callback,
        ?object $object = null,
    ) {
        $this->type = \get_debug_type($object);

        if ($object !== null) {
            $object = \WeakReference::create($object);
        }

        $this->object = $object;
    }

    /**
     * Creates the closure, which refers to the bound object of the given
     * closure weakly.
     *
     * ```
     * $closure = WeakClosure::from($window->close(...));
     *
     * $closure(); // calls $window->close()
     * ```
     *
     * The closure without the bound object is called as is.
     *
     * @api
     *
     * @template TArgClosure of \Closure
     *
     * @param TArgClosure $callback
     *
     * @return self<TArgClosure>
     */
    public static function from(\Closure $callback): self
    {
        $object = ($function = new \ReflectionFunction($callback))
            ->getClosureThis();

        // The weak closure converted to the closure is already weak, while
        // nothing else refers to it, so it cannot be referenced weakly
        if ($object instanceof self && $function->getName() === '__invoke') {
            return $object;
        }

        if ($object !== null) {
            $callback = self::unbind($callback, $function);
        }

        // @phpstan-ignore return.type (the weak closure has the same arguments and result as the original one)
        return new self($callback, $object);
    }

    /**
     * Creates the closure, which refers to the bound object of the given
     * closure weakly, as the {@see \Closure} instance. The same as
     * `WeakClosure::from($callback)->toClosure()`.
     *
     * ```
     * $closure = WeakClosure::create($window->close(...));
     *
     * $closure(); // calls $window->close()
     * ```
     *
     * @api
     *
     * @template TArgClosure of \Closure
     *
     * @param TArgClosure $callback
     *
     * @return TArgClosure the closure with the same arguments and result,
     *         which throws {@see ObjectReleasedException} in case of the
     *         bound object has already been released
     */
    public static function create(\Closure $callback): \Closure
    {
        return self::from($callback)
            ->toClosure();
    }

    /**
     * Converts the closure to the one, which does not refer to the bound
     * object, and receives the object as the first argument instead.
     *
     * @return \Closure(object, mixed...):mixed
     */
    private static function unbind(\Closure $callback, \ReflectionFunction $function): \Closure
    {
        if ($function->isAnonymous()) {
            return self::unbindAnonymous($callback);
        }

        return self::unbindMethod($function);
    }

    /**
     * @return \Closure(object, mixed...):mixed
     */
    private static function unbindAnonymous(\Closure $callback): \Closure
    {
        // A closure using the "$this" cannot be unbound, so it is
        // rebound to a dummy object instead. The scope is preserved.
        $callback = $callback->bindTo(new \stdClass());

        return static fn(object $object, mixed ...$args): mixed
            => $callback->bindTo($object)(...$args);
    }

    /**
     * The method closure cannot be rebound to another object, so the
     * method is called by the reflection instead.
     *
     * @return \Closure(object, mixed...):mixed
     */
    private static function unbindMethod(\ReflectionFunction $function): \Closure
    {
        $name = $function->getName();

        // @phpstan-ignore property.nonObject (a method closure always has a scope, the class declaring the method)
        $class = $function->getClosureScopeClass()->name;

        if (self::isMagicCall($function, $class)) {
            $method = new \ReflectionMethod($class, '__call');

            return static fn(object $object, mixed ...$args): mixed
                => $method->invoke($object, $name, $args);
        }

        $method = new \ReflectionMethod($class, $name);

        return static fn(object $object, mixed ...$args): mixed
            => $method->invoke($object, ...$args);
    }

    /**
     * Checks whether the method closure calls the "__call()" magic method.
     *
     * The closure of an undefined or inaccessible (at the place of the
     * creation) method is the internal trampoline function, which calls
     * the "__call()" magic method instead.
     */
    private static function isMagicCall(\ReflectionFunction $function, string $class): bool
    {
        $name = $function->getName();

        if (!\method_exists($class, $name)) {
            return true;
        }

        return $function->isInternal()
            && !new \ReflectionMethod($class, $name)->isInternal();
    }

    /**
     * Returns the closure as the {@see \Closure} instance.
     *
     * The closure without the bound object is returned as is.
     *
     * ```
     * $closure = static fn(): int => 42;
     *
     * assert(WeakClosure::from($closure)->toClosure() === $closure);
     * ```
     *
     * @api
     *
     * @return TClosure
     */
    public function toClosure(): \Closure
    {
        $closure = $this->callback;

        if ($this->object !== null) {
            $closure = $this->__invoke(...);
        }

        // @phpstan-ignore return.type (the weak closure has the same arguments and result as the original one)
        return $closure;
    }

    /**
     * Calls the closure with the bound object.
     *
     * @throws ObjectReleasedException in case of the bound object has
     *         already been released
     */
    public function __invoke(mixed ...$args): mixed
    {
        if ($this->object === null) {
            return ($this->callback)(...$args);
        }

        $object = $this->object->get();

        if ($object === null) {
            throw ObjectReleasedException::becauseClosureObjectIsReleased($this->type);
        }

        return ($this->callback)($object, ...$args);
    }
}
