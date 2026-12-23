<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body;

use Boson\Contracts\Http\MessageInterface;

/**
 * Responsible for optional decoding of the body of a message, depending
 * on external factors: For example, the presence of a driver
 * or the required header in the message.
 *
 * @template-covariant TBody of mixed = mixed
 *
 * @template-extends BodyDecoderInterface<TBody>
 */
interface SpecializedBodyDecoderInterface extends BodyDecoderInterface
{
    public function isDecodable(MessageInterface $message): bool;
}
