<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests\Stub;

use Boson\Component\Http\Body\SpecializedBodyDecoderInterface;
use Boson\Contracts\Http\MessageInterface;

final class RecordingBodyDecoder implements SpecializedBodyDecoderInterface
{
    public int $checks = 0;

    public int $decodes = 0;

    public function __construct(
        private readonly bool $isDecodable,
        private readonly mixed $body = null,
        private readonly ?\Throwable $error = null,
    ) {}

    public function isDecodable(MessageInterface $message): bool
    {
        ++$this->checks;

        return $this->isDecodable;
    }

    public function decode(MessageInterface $message): mixed
    {
        ++$this->decodes;

        if ($this->error !== null) {
            throw $this->error;
        }

        return $this->body;
    }
}
