<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body;

use Boson\Component\Http\Body\Exception\OutOfMemoryException;
use Boson\Component\Http\Body\Exception\UnsupportedBodyException;
use Boson\Contracts\Http\MessageInterface;

/**
 * Reads the whole body of a message into a string of a limited size,
 * whether the body is a string or a sequence of the string chunks.
 *
 * ```
 * $reader = new BodyReader(maxSize: 1024);
 *
 * echo $reader->read($request); // "key=value"
 * ```
 *
 * Note: A body that can be iterated only once, like
 *       a {@see \Generator}, can be read only once.
 *
 * @api
 */
final readonly class BodyReader
{
    /**
     * The same as the default value of the "post_max_size"
     * directive of PHP.
     *
     * @var int<1, max>
     */
    public const int DEFAULT_MAX_SIZE = 8 * 1024 * 1024;

    public function __construct(
        /**
         * The maximum allowed size of the body, in bytes.
         *
         * @var int<0, max>
         */
        private int $maxSize = self::DEFAULT_MAX_SIZE,
    ) {}

    /**
     * @throws OutOfMemoryException in case of the body is larger than
     *         the allowed size
     * @throws UnsupportedBodyException in case of the body is neither a string
     *         nor a sequence of strings, or it is a generator that
     *         has already been read
     */
    public function read(MessageInterface $message): string
    {
        $body = $message->body;

        if (\is_string($body)) {
            $this->assertSizeIsAllowed(\strlen($body));

            return $body;
        }

        if (!\is_iterable($body)) {
            throw UnsupportedBodyException::becauseBodyTypeIsNotSupported(\get_debug_type($body));
        }

        if ($body instanceof \Generator && self::isEmpty($body)) {
            return '';
        }

        $result = '';

        foreach ($body as $chunk) {
            if (!\is_string($chunk)) {
                throw UnsupportedBodyException::becauseChunkTypeIsNotSupported(\get_debug_type($chunk));
            }

            // Otherwise an unlimited sequence exhausts the memory before it is rejected
            $this->assertSizeIsAllowed(\strlen($result) + \strlen($chunk));

            $result .= $chunk;
        }

        return $result;
    }

    /**
     * Checks whether the generator contains no chunks, while
     * the one that is already read (even partly) is rejected.
     *
     * @param \Generator<mixed, mixed> $body
     *
     * @throws UnsupportedBodyException
     */
    private static function isEmpty(\Generator $body): bool
    {
        if (new \ReflectionGenerator($body)->isClosed()) {
            throw UnsupportedBodyException::becauseBodyIsAlreadyRead();
        }

        // The generator is started here, so the rewinding below does
        // not run its code and fails only in case of it is partly read
        if (!$body->valid()) {
            return true;
        }

        try {
            $body->rewind();
        } catch (\Exception $e) {
            throw UnsupportedBodyException::becauseBodyIsAlreadyRead($e);
        }

        return false;
    }

    /**
     * @param int<0, max> $size
     *
     * @throws OutOfMemoryException
     */
    private function assertSizeIsAllowed(int $size): void
    {
        if ($size > $this->maxSize) {
            throw OutOfMemoryException::becauseMemoryLimitOverflow($size, $this->maxSize);
        }
    }
}
