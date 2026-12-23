<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\BodyReader;
use Boson\Component\Http\Body\Exception\OutOfMemoryException;
use Boson\Component\Http\Body\Exception\UnsupportedBodyException;
use Boson\Component\Http\Request;
use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\MessageInterface;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class BodyReaderTest
{
    public function testStringBodyIsReturnedAsIs(): void
    {
        Assert::same(new BodyReader()->read(new Request(body: 'key=value')), 'key=value');
    }

    public function testEmptyBodyIsRead(): void
    {
        Assert::same(new BodyReader()->read(new Request()), '');
    }

    public function testChunksAreJoined(): void
    {
        Assert::same(new BodyReader()->read(new Request(body: ['key', '=', 'value'])), 'key=value');
    }

    public function testGeneratorIsRead(): void
    {
        $body = (static function (): \Generator {
            yield 'key';
            yield '=value';
        })();

        Assert::same(new BodyReader()->read(new Request(body: $body)), 'key=value');
    }

    public function testBodyOfMaxSizeIsAllowed(): void
    {
        Assert::same(new BodyReader(maxSize: 4)->read(new Request(body: 'abcd')), 'abcd');
        Assert::same(new BodyReader(maxSize: 4)->read(new Request(body: ['ab', 'cd'])), 'abcd');
    }

    public function testDefaultMaxSizeIsTheOneOfPhp(): void
    {
        Assert::same(BodyReader::DEFAULT_MAX_SIZE, 8 * 1024 * 1024);
    }

    public function testTooLargeStringIsRejected(): never
    {
        Expect::exception(OutOfMemoryException::class)
            ->withMessage('Payload size of 5 bytes exceeds available 4 bytes');

        new BodyReader(maxSize: 4)->read(new Request(body: 'abcde'));
    }

    public function testTooLargeSequenceIsRejected(): never
    {
        Expect::exception(OutOfMemoryException::class)
            ->withMessage('Payload size of 6 bytes exceeds available 4 bytes');

        new BodyReader(maxSize: 4)->read(new Request(body: ['abc', 'def']));
    }

    public function testSequenceIsStoppedAtTheLimit(): never
    {
        $body = (static function (): \Generator {
            yield 'ab';
            yield 'ab';
            yield 'ab';

            Assert::fail('The chunk after the limit must not be read');
        })();

        Expect::exception(OutOfMemoryException::class)
            ->withMessage('Payload size of 6 bytes exceeds available 5 bytes');

        new BodyReader(maxSize: 5)->read(new Request(body: $body));
    }

    /**
     * Regression: The second read of a generator failed
     * with an error of the engine.
     */
    public function testGeneratorCannotBeReadAgain(): never
    {
        $request = new Request(body: (static function (): \Generator {
            yield 'key=value';
        })());

        new BodyReader()->read($request);

        Expect::exception(UnsupportedBodyException::class)
            ->withMessage('The body can be read only once, and it has already been read');

        new BodyReader()->read($request);
    }

    /**
     * Regression: A partly read generator failed
     * with an error of the engine.
     */
    public function testPartlyReadGeneratorIsRejected(): never
    {
        $body = (static function (): \Generator {
            yield 'key';
            yield '=value';
        })();

        $body->next();

        Expect::exception(UnsupportedBodyException::class)
            ->withMessage('The body can be read only once, and it has already been read');

        new BodyReader()->read(new Request(body: $body));
    }

    public function testGeneratorAtItsFirstChunkIsRead(): void
    {
        $body = (static function (): \Generator {
            yield 'key';
            yield '=value';
        })();

        $body->current();

        Assert::same(new BodyReader()->read(new Request(body: $body)), 'key=value');
    }

    public function testGeneratorWithoutChunksIsEmpty(): void
    {
        $body = (static function (): \Generator {
            yield from [];
        })();

        Assert::same(new BodyReader()->read(new Request(body: $body)), '');
    }

    public function testErrorOfGeneratorIsNotSuppressed(): never
    {
        $body = (static function (): \Generator {
            throw new \LogicException('The error of the body');
            yield 'unreachable';
        })();

        Expect::exception(\LogicException::class)
            ->withMessage('The error of the body');

        new BodyReader()->read(new Request(body: $body));
    }

    public function testListOfChunksCanBeReadAgain(): void
    {
        $request = new Request(body: ['key', '=value']);

        Assert::same(new BodyReader()->read($request), 'key=value');
        Assert::same(new BodyReader()->read($request), 'key=value');
    }

    public function testNotIterableBodyIsRejected(): never
    {
        Expect::exception(UnsupportedBodyException::class)
            ->withMessage('The body must be a string or a sequence of strings, but int given');

        new BodyReader()->read(self::message(42));
    }

    public function testNotStringChunkIsRejected(): never
    {
        Expect::exception(UnsupportedBodyException::class)
            ->withMessage('A chunk of the body must be a string, but int given');

        new BodyReader()->read(self::message(['a', 42]));
    }

    /**
     * @return MessageInterface<mixed>
     */
    private static function message(mixed $body): MessageInterface
    {
        return new readonly class ($body) implements MessageInterface {
            public HeadersInterface $headers;

            public function __construct(
                public mixed $body,
            ) {
                $this->headers = new Request()->headers;
            }
        };
    }
}
