<?php

declare(strict_types=1);

namespace Boson\Contracts\Http;

use Boson\Contracts\Uri\UrlInterface;

/**
 * Representation of an incoming (received) HTTP request.
 *
 * Unlike the {@see RequestInterface}, the target of the incoming request
 * is already known, so it is ALWAYS a {@see UrlInterface URL}.
 *
 * @template-covariant TBody of mixed = mixed
 *
 * @template-extends RequestInterface<TBody>
 */
interface IncomingRequestInterface extends RequestInterface
{
    /**
     * Gets a target of the request.
     *
     * Unlike the {@see RequestInterface::$url}, the target of the
     * incoming request is never a relative reference.
     *
     * @link https://httpwg.org/specs/rfc9110.html#target.resource
     */
    public UrlInterface $url { get; }
}
