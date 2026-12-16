<?php

declare(strict_types=1);

namespace Boson\Contracts\Http;

use Boson\Contracts\Http\Component\ProtocolInterface;

/**
 * Representation of an incoming (received) HTTP request.
 *
 * In addition to the {@see RequestInterface}, which is defined by the
 * sender, it provides the information that is known to the recipient only.
 *
 * @link https://httpwg.org/specs/rfc9110.html#target.resource
 *
 * @template-covariant TBody of mixed = mixed
 *
 * @template-extends RequestInterface<TBody>
 */
interface IncomingRequestInterface extends RequestInterface
{
    /**
     * Gets a protocol by which the request was received.
     *
     * @link https://httpwg.org/specs/rfc9110.html#protocol.version
     */
    public ProtocolInterface $protocol { get; }

    /**
     * Gets a network address of the client that sent the request.
     *
     * An address is a string in the first place: It is either a string
     * or an object, whose string representation is ALWAYS the address.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3875#section-4.1.8
     *
     * @var non-empty-string|\Stringable
     */
    public string|\Stringable $remoteAddress { get; }
}
