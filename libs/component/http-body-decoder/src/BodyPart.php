<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body;

use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Contracts\Http\MessageInterface;

/**
 * A part of a "multipart" body: A message inside another message,
 * with its own headers and its own (already decoded) body.
 *
 * ```
 * foreach ($decoder->decode($request) as $part) {
 *     echo $part->headers->first('content-type'); // "application/json"
 *     echo $part->body['example'];                // "value"
 * }
 * ```
 *
 * A field of a form and an uploaded file are both such parts.
 *
 * @link https://www.rfc-editor.org/rfc/rfc2046.html#section-5.1
 *
 * @api
 *
 * @phpstan-import-type HeadersListType from HeadersMap
 *
 * @template-covariant TBody of mixed = mixed
 *
 * @template-implements MessageInterface<TBody>
 */
final readonly class BodyPart implements MessageInterface
{
    public HeadersMap $headers;

    /**
     * @param HeadersListType $headers
     *
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public function __construct(
        iterable $headers = [],
        /**
         * @var TBody
         */
        public mixed $body = '',
    ) {
        $this->headers = HeadersMap::from($headers);
    }
}
