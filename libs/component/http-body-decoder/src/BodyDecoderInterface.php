<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body;

use Boson\Component\Http\Body\Exception\BodyDecoderException;
use Boson\Contracts\Http\MessageInterface;

/**
 * Responsible for decoding the body of a message.
 *
 * The type of the decoded body is defined by the implementation and can
 * be specified using the `TBody` template.
 *
 * ```
 * BodyDecoderInterface<list<BodyPart>>
 * ```
 *
 * @template-covariant TBody of mixed = mixed
 */
interface BodyDecoderInterface
{
    /**
     * Decodes the body of the message, whether it is a request,
     * a response or a part of another message.
     *
     * ```
     * $fields = $decoder->decode($request);
     *
     * echo $fields['user']['name']; // "John"
     * ```
     *
     * @param MessageInterface<string|iterable<mixed, string>> $message
     *
     * @return TBody
     * @throws BodyDecoderException in case of the body cannot be decoded
     */
    public function decode(MessageInterface $message): mixed;
}
