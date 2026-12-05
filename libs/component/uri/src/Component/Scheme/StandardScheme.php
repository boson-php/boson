<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Scheme;

use Boson\Component\Uri\Component\Scheme;
use Boson\Contracts\Uri\Component\SchemeInterface;

/**
 * A built-in (standard) scheme, available through the {@see Scheme} constants.
 *
 * @api
 *
 * @phpstan-sealed NetworkStandardScheme
 */
readonly class StandardScheme implements SchemeInterface
{
    use SchemeImpl;

    /**
     * @internal the set of the built-in schemes is defined by the library,
     *           use {@see Scheme::from()} or the {@see Scheme} constants instead
     *
     * @param non-empty-string $name
     */
    public function __construct(string $name)
    {
        $this->name = \strtolower($name);
    }
}
