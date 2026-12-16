<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Protocol;

use Boson\Contracts\Http\Component\ProtocolInterface;

final readonly class HttpProtocol implements ProtocolInterface
{
    use ProtocolImpl;

    /**
     * @var non-empty-string
     */
    private const string NAME = 'HTTP';

    /**
     * @var non-empty-string
     */
    public string $version;

    /**
     * @internal this is an internal library constructor, please do not use it in your code
     * @psalm-internal Boson\Component\Http\Component
     */
    public function __construct(string $version)
    {
        self::assertValidVersion($version);

        $this->name = self::NAME;
        $this->version = $version;
    }

    public function toString(): string
    {
        return $this->name . '/' . $this->version;
    }
}
