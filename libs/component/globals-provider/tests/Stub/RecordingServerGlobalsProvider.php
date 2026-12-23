<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests\Stub;

use Boson\Component\GlobalsProvider\ServerGlobalsProviderInterface;
use Boson\Contracts\Http\RequestInterface;

/**
 * Returns the given server globals and records every received request.
 */
final class RecordingServerGlobalsProvider implements ServerGlobalsProviderInterface
{
    /**
     * The requests received by the provider, in the order of the calls.
     *
     * @var list<RequestInterface>
     */
    public private(set) array $requests = [];

    public function __construct(
        /**
         * The server globals returned for any request.
         *
         * @var array<non-empty-string, scalar>
         */
        private readonly array $globals = [],
    ) {}

    #[\Override]
    public function getServerGlobals(RequestInterface $request): array
    {
        $this->requests[] = $request;

        return $this->globals;
    }
}
