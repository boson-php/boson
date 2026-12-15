<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider;

use Boson\Contracts\Http\RequestInterface;

/**
 * Provides the values of the PHP `$_SERVER` superglobal for a request.
 */
interface ServerGlobalsProviderInterface
{
    /**
     * @return array<non-empty-string, scalar>
     */
    public function getServerGlobals(RequestInterface $request): array;
}
