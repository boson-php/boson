<?php

declare(strict_types=1);

namespace Boson\Bridge\Http\Tests\Stub;

use Boson\Component\Http\Body\BodyDecoderInterface;
use Boson\Contracts\Http\RequestInterface;

/**
 * Body decoder that returns a predefined result and
 * remembers every request it was asked to decode.
 */
final class RecordingBodyDecoder implements BodyDecoderInterface
{
    /**
     * The requests passed to {@see decode()}, in the order of calls.
     *
     * @var list<RequestInterface>
     */
    public private(set) array $requests = [];

    public function __construct(
        /**
         * The result returned for every request.
         *
         * @var array<non-empty-string, scalar|array<array-key, mixed>|null>
         */
        private readonly array $decoded = [],
    ) {}

    public function decode(RequestInterface $request): array
    {
        $this->requests[] = $request;

        return $this->decoded;
    }
}
