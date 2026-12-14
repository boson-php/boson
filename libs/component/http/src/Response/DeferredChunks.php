<?php

declare(strict_types=1);

namespace Boson\Component\Http\Response;

/**
 * The chunks of the body provided by the function on each iteration,
 * so the body may be read several times.
 *
 * @template-implements \IteratorAggregate<mixed, string>
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class DeferredChunks implements \IteratorAggregate
{
    public function __construct(
        /**
         * @var \Closure(): iterable<mixed, string>
         */
        private \Closure $chunks,
    ) {}

    /**
     * @return \Generator<mixed, string>
     */
    public function getIterator(): \Generator
    {
        yield from ($this->chunks)();
    }
}
