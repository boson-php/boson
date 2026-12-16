<?php

declare(strict_types=1);

namespace Boson\Contracts\Http;

use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Uri\UrlInterface;

/**
 * Representation of an HTTP request: The method, the target, the headers
 * and the body, i.e. everything that is defined by the sender.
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
     * The target is ALWAYS an absolute {@see UrlInterface URL}
     * and never a relative reference.
     *
     * @link https://httpwg.org/specs/rfc9110.html#target.resource
     */
    public UrlInterface $url { get; }
}
