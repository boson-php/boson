<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests;

use Boson\Component\WeakType\Exception\InvalidClosureException;
use Boson\Component\WeakType\Exception\ObjectReleasedException;
use Boson\Component\WeakType\Tests\WeakClosureTest\ChildStub;
use Boson\Component\WeakType\Tests\WeakClosureTest\MagicStub;
use Boson\Component\WeakType\Tests\WeakClosureTest\StaticStub;
use Boson\Component\WeakType\WeakClosure;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class WeakClosureTest
{
    public function testStaticClosureIsReturnedAsIs(): void
    {
        $closure = static fn(): int => 123;

        Assert::same(WeakClosure::create($closure), $closure);
    }

    public function testStaticMethodIsReturnedAsIs(): void
    {
        $closure = StaticStub::value(...);

        Assert::same(WeakClosure::create($closure), $closure);
        Assert::same($closure(), 10);
    }

    public function testFromStaticClosure(): void
    {
        $closure = static fn(int $value): int => $value * 2;
        $weak = WeakClosure::from($closure);

        Assert::same($weak(21), 42);
        Assert::same($weak->toClosure(), $closure);
    }

    public function testFromBoundClosure(): void
    {
        $object = new class {
            public function foo(int $value): int
            {
                return $value * 2;
            }
        };

        $weak = WeakClosure::from($object->foo(...));

        Assert::same($weak(21), 42);
        Assert::same($weak->toClosure()(21), 42);
    }

    public function testFromDoesNotKeepObjectAlive(): void
    {
        $object = new class {
            public function foo(): void {}
        };

        $reference = \WeakReference::create($object);
        $weak = WeakClosure::from($object->foo(...));

        unset($object);

        Assert::null($reference->get());

        Expect::exception(ObjectReleasedException::class);

        $weak();
    }

    public function testToClosureCallAfterReleaseFails(): void
    {
        $object = new class {
            public function foo(): void {}
        };

        $closure = WeakClosure::from($object->foo(...))->toClosure();

        unset($object);

        Expect::exception(ObjectReleasedException::class);

        $closure();
    }

    public function testAnonymousClosure(): void
    {
        $object = new class {
            private int $value = 42;

            public function get(): \Closure
            {
                return function (int $add): int {
                    return $this->value + $add;
                };
            }
        };

        Assert::same(WeakClosure::create($object->get())(1), 43);
    }

    public function testAnonymousClosureKeepsDeclaringScope(): void
    {
        $object = new ChildStub();

        Assert::same(WeakClosure::create($object->getAnonymous())(), 'parent private');
    }

    public function testPublicMethod(): void
    {
        $object = new class {
            public function foo(int $value): int
            {
                return $value * 2;
            }
        };

        Assert::same(WeakClosure::create($object->foo(...))(21), 42);
    }

    public function testProtectedMethod(): void
    {
        $object = new class {
            protected function foo(): int
            {
                return 123;
            }

            public function get(): \Closure
            {
                return $this->foo(...);
            }
        };

        Assert::same(WeakClosure::create($object->get())(), 123);
    }

    public function testPrivateParentMethod(): void
    {
        $object = new ChildStub();

        Assert::same(WeakClosure::create($object->getMethod())(), 'parent private');
    }

    public function testInvokeMethod(): void
    {
        $object = new class {
            public function __invoke(): int
            {
                return 7;
            }
        };

        Assert::same(WeakClosure::create($object(...))(), 7);
    }

    public function testMagicMethod(): void
    {
        $object = new MagicStub();

        Assert::same(WeakClosure::create($object->undefined(...))(1, 2), 'undefined(1, 2)');
    }

    public function testInaccessibleMethodCallsMagicMethod(): void
    {
        $object = new MagicStub();

        Assert::same(WeakClosure::create($object->hidden(...))(1), 'hidden(1)');
    }

    public function testWeakClosureIsNotWrappedTwice(): void
    {
        $object = new class {
            public function foo(): int
            {
                return 42;
            }
        };

        $weak = WeakClosure::from($object->foo(...));

        Assert::same(WeakClosure::from($weak->toClosure()), $weak);
        Assert::same(WeakClosure::create(WeakClosure::create($object->foo(...)))(), 42);
    }

    public function testParentMethod(): void
    {
        $object = new ChildStub();

        Assert::same(WeakClosure::create($object->getParentName())(), 'parent');
    }

    public function testGenerator(): void
    {
        $object = new class {
            private int $value = 5;

            public function get(): \Closure
            {
                return function (): \Generator {
                    yield $this->value;
                };
            }
        };

        Assert::same(\iterator_to_array(WeakClosure::create($object->get())()), [5]);
    }

    public function testMethodStaticVariablesArePreserved(): void
    {
        $object = new class {
            public function next(): int
            {
                static $counter = 0;

                return ++$counter;
            }
        };

        $closure = WeakClosure::create($object->next(...));
        $closure();

        Assert::same($closure(), 2);
    }

    public function testByReferenceParameterIsRejected(): void
    {
        $object = new class {
            public function increment(int &$value): void
            {
                ++$value;
            }
        };

        Expect::exception(InvalidClosureException::class)
            ->withMessage('Cannot convert the closure, its parameter $value is passed by reference');

        WeakClosure::create($object->increment(...));
    }

    public function testByReferenceResultIsRejected(): void
    {
        $object = new class {
            /**
             * @var list<int>
             */
            public array $items = [];

            /**
             * @return list<int>
             */
            public function &items(): array
            {
                return $this->items;
            }
        };

        Expect::exception(InvalidClosureException::class);

        WeakClosure::create($object->items(...));
    }

    public function testAnonymousStaticVariablesAreRejected(): void
    {
        $object = new class {
            public function get(): \Closure
            {
                return function (): int {
                    static $counter = 0;

                    return ++$counter;
                };
            }
        };

        Expect::exception(InvalidClosureException::class);

        WeakClosure::create($object->get());
    }

    public function testAnonymousReferenceCapturedVariablesAreRejected(): void
    {
        $object = new class {
            public function get(): \Closure
            {
                $counter = 0;

                return function () use (&$counter): int {
                    return ++$counter;
                };
            }
        };

        Expect::exception(InvalidClosureException::class)
            ->withMessage('Cannot convert the closure, its variable $counter is captured by reference');

        WeakClosure::create($object->get());
    }

    public function testMethodNamedArgumentObject(): void
    {
        $object = new class {
            public function foo(int $object): int
            {
                return $object;
            }
        };

        Assert::same(WeakClosure::create($object->foo(...))(object: 5), 5);
    }

    public function testAnonymousNamedArgumentObject(): void
    {
        $object = new class {
            public function get(): \Closure
            {
                return function (int $object): int {
                    return $object;
                };
            }
        };

        Assert::same(WeakClosure::create($object->get())(object: 5), 5);
    }

    public function testMagicMethodNamedArgumentObject(): void
    {
        $object = new MagicStub();

        Assert::same(WeakClosure::create($object->undefined(...))(object: 5), 'undefined(5)');
    }

    public function testAnonymousCapturedVariablesAreAllowed(): void
    {
        $object = new class {
            public function get(int $value): \Closure
            {
                return fn(): int => $value;
            }
        };

        Assert::same(WeakClosure::create($object->get(42))(), 42);
    }

    public function testInternalMethod(): void
    {
        $object = new \ArrayObject([1, 2, 3]);

        Assert::same(WeakClosure::create($object->count(...))(), 3);
    }

    public function testNamedArguments(): void
    {
        $object = new class {
            public function foo(int $a, int $b): int
            {
                return $a - $b;
            }
        };

        Assert::same(WeakClosure::create($object->foo(...))(b: 1, a: 3), 2);
    }

    public function testMethodClosureDoesNotKeepObjectAlive(): void
    {
        $object = new class {
            public function foo(): void {}
        };

        $reference = \WeakReference::create($object);
        $closure = WeakClosure::create($object->foo(...));

        unset($object);

        Assert::null($reference->get());
    }

    public function testAnonymousClosureDoesNotKeepObjectAlive(): void
    {
        $object = new class {
            public function get(): \Closure
            {
                return function (): void {};
            }
        };

        $reference = \WeakReference::create($object);
        $closure = WeakClosure::create($object->get());

        unset($object);

        Assert::null($reference->get());
    }

    public function testCallAfterReleaseFails(): void
    {
        $closure = (static function (): \Closure {
            $object = new class {
                public function foo(): int
                {
                    return 42;
                }
            };

            return WeakClosure::create($object->foo(...));
        })();

        Expect::exception(ObjectReleasedException::class)
            ->withMessage('Cannot call the closure, its bound instance of class@anonymous has already been released');

        $closure();
    }

    public function testRepeatedCallAfterReleaseFails(): void
    {
        $closure = (static function (): \Closure {
            $object = new class {
                public function foo(): int
                {
                    return 1;
                }
            };

            return WeakClosure::create($object->foo(...));
        })();

        try {
            $closure();
        } catch (ObjectReleasedException) {
        }

        Expect::exception(ObjectReleasedException::class);

        $closure();
    }
}
