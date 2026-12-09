<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Scheme;

use Boson\Component\Uri\Component\Scheme;

/**
 * A built-in (standard) scheme of a network protocol (e.g. "http" or "https"),
 * available through the {@see Scheme} constants.
 *
 * Unlike other schemes, a network one ALWAYS has a known default port,
 * since the port is a part of the network transport.
 *
 * ```
 * $scheme = Scheme::Https;
 *
 * assert($scheme instanceof NetworkStandardScheme);
 * assert($scheme->port === 443);
 * ```
 *
 * @api
 */
final readonly class NetworkStandardScheme extends StandardScheme
{
    /**
     * @param non-empty-string $name
     *
     * @internal the set of the built-in schemes is defined by the library,
     *           use {@see Scheme::from()} or the {@see Scheme} constants instead
     */
    public function __construct(
        string $name,
        /**
         * Gets the default port of the network protocol.
         *
         * The port is implied in case of the URI does not contain
         * the explicit one.
         *
         * ```
         * $url = new Url(Scheme::Https, new Authority('example.com'));
         *
         * assert($url->port === null);
         * assert(Scheme::Https->port === 443);
         * ```
         *
         * @var int<0, 65535>
         */
        public int $port,
    ) {
        parent::__construct($name);
    }
}
