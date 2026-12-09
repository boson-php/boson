<?php

declare(strict_types=1);

namespace Boson\Contracts\Http;

use Boson\Contracts\Http\Component\StatusCodeInterface;

/**
 * Representation of an HTTP response.
 *
 * @link https://httpwg.org/specs/rfc9110.html#message.abstraction
 *
 * @template-covariant TBody of mixed = mixed
 *
 * @template-extends MessageInterface<TBody>
 */
interface ResponseInterface extends MessageInterface
{
    /**
     * Gets a status code of the response.
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.codes
     */
    public StatusCodeInterface $status { get; }
}
