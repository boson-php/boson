<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body;

use Boson\Contracts\Http\MessageInterface;

/**
 * Decodes the body by the first of the given decoders that supports
 * the message, or returns the body as is in case of there is no such
 * decoder.
 *
 * ```
 * $decoder = new CompoundBodyDecoder([
 *     new FormUrlEncodedDecoder(),
 *     new MultipartDecoder(),
 * ]);
 * ```
 *
 * Note: An error of the decoder that supports the message
 *       is the error of the whole decoding.
 *
 * @api
 *
 * @template-implements BodyDecoderInterface<mixed>
 */
final readonly class CompoundBodyDecoder implements BodyDecoderInterface
{
    /**
     * @var list<SpecializedBodyDecoderInterface>
     */
    private array $decoders;

    /**
     * @param iterable<mixed, SpecializedBodyDecoderInterface> $decoders
     */
    public function __construct(iterable $decoders = [])
    {
        $this->decoders = \iterator_to_array($decoders, false);
    }

    public function decode(MessageInterface $message): mixed
    {
        foreach ($this->decoders as $decoder) {
            if ($decoder->isDecodable($message)) {
                return $decoder->decode($message);
            }
        }

        return $message->body;
    }
}
