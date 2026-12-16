<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests\Stub;

use Boson\Component\GlobalsProvider\ServerGlobalsProviderInterface;
use Boson\Contracts\Http\RequestInterface;

final class RecordingServerGlobalsProvider implements ServerGlobalsProviderInterface
{
    /**
     * @var list<RequestInterface>
     */
    public private(set) array $requests = [];

    public function __construct(
        /**
         * @var array<non-empty-string, scalar>
         */
        private readonly array $server = [],
    ) {}

    public function getServerGlobals(RequestInterface $request): array
    {
        $this->requests[] = $request;

        return $this->server;
    }
}
