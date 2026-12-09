<?php

declare(strict_types=1);

namespace Boson\Contracts\Http;

use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Uri\UriInterface;
use Boson\Contracts\Uri\UrlInterface;

/**
 * Representation of an HTTP request.
 *
 * The target of the request ({@see $url}) may be a relative reference,
 * which is resolved when sending. A request whose target is ALWAYS
 * a {@see UrlInterface URL} is the {@see IncomingRequestInterface}.
 *
 * @link https://httpwg.org/specs/rfc9110.html#message.abstraction
 *
 * @template-covariant TBody of mixed = mixed
 *
 * @template-extends MessageInterface<TBody>
 */
interface RequestInterface extends MessageInterface
{
    /**
     * Gets an HTTP method of the request.
     *
     * @link https://httpwg.org/specs/rfc9110.html#methods
     */
    public MethodInterface $method { get; }

    /**
     * Gets a target of the request.
     *
     * The value is either a {@see UrlInterface URL}
     * or a relative reference.
     *
     * @link https://httpwg.org/specs/rfc9110.html#target.resource
     */
    public UriInterface $url { get; }
}
