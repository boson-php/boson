<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Scheme;

use Boson\Component\Uri\Component\Scheme;

/**
 * A built-in (standard) scheme of a network protocol (like "https"),
 * which has a default port.
 *
 * ```
 * assert(Scheme::Https->port === 443);
 * ```
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri
 */
final readonly class NetworkStandardScheme extends StandardScheme
{
    /**
     * @param non-empty-string $name
     *
     * @internal the set of the built-in schemes is defined by the library,
     *           use the {@see Scheme} constants instead
     */
    public function __construct(
        string $name,
        /**
         * Gets the default port of the network protocol, implied
         * in case of the URI does not contain the explicit one.
         *
         * @var int<0, 65535>
         */
        public int $port,
    ) {
        parent::__construct($name);
    }
}
