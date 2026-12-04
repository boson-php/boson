<?php

declare(strict_types=1);

namespace Boson\Contracts\Http;

use Boson\Contracts\Http\Component\HeadersInterface;

/**
 * Representation of an HTTP message: The common part of
 * a {@see RequestInterface} and a {@see ResponseInterface}.
 *
 * The message is read-only: None of the properties can be changed through
 * this interface.
 *
 * The type of the {@see $body} is defined by the implementation and can be
 * specified using the `TBody` template, for example a {@see string} for
 * a buffered body or an object for a body that is read on demand.
 *
 * ```
 * MessageInterface<string>
 * ```
 *
 * @link https://httpwg.org/specs/rfc9110.html#message.abstraction
 *
 * @template-covariant TBody of mixed = mixed
 */
interface MessageInterface
{
    /**
     * Gets a list of the HTTP headers of the message.
     *
     * @link https://httpwg.org/specs/rfc9110.html#header.fields
     */
    public HeadersInterface $headers { get; }

    /**
     * Gets a content (body) of the message.
     *
     * @link https://httpwg.org/specs/rfc9110.html#content
     *
     * @var TBody
     */
    public mixed $body { get; }
}
