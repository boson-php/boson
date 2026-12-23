<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers;

use Boson\Contracts\Http\Component\HeadersInterface;

/**
 * Reads the decoded value of a header from the headers.
 *
 * The type of the result is defined by the reader, whatever a string
 * or an object the value of the header is provided by the headers.
 *
 * ```
 * $contentType = $reader->read($request->headers);
 *
 * echo $contentType?->value; // "text/html"
 * ```
 *
 * @template-covariant T of object = object
 */
interface HeaderReaderInterface
{
    /**
     * Returns the decoded value of the header, or {@see null}
     * in case of the header is not defined.
     *
     * @return T|null
     */
    public function read(HeadersInterface $headers): ?object;
}
