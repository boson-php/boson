<?php

declare(strict_types=1);

namespace Boson\Bridge\Http\Tests\Stub;

use Boson\Component\GlobalsProvider\ServerGlobalsProviderInterface;
use Boson\Contracts\Http\RequestInterface;

/**
 * Server globals provider that returns predefined globals and
 * remembers every request it was asked about.
 */
final class RecordingServerGlobalsProvider implements ServerGlobalsProviderInterface
{
    /**
     * The requests passed to {@see getServerGlobals()}, in the order of calls.
     *
     * @var list<RequestInterface>
     */
    public private(set) array $requests = [];

    public function __construct(
        /**
         * The globals returned for every request.
         *
         * @var array<non-empty-string, scalar>
         */
        private readonly array $globals = [],
    ) {}

    public function getServerGlobals(RequestInterface $request): array
    {
        $this->requests[] = $request;

        return $this->globals;
    }
}
