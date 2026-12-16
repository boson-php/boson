<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Component;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Representation of a protocol by which a message is transferred:
 * Its name and an optional version.
 *
 * ```
 * HTTP/1.1
 * HTTP/2
 * IRC/6.9
 * RTA/x11
 * websocket
 * ```
 *
 * Two protocols are equal in case of their versions are equal and their
 * names are equal regardless of the case.
 *
 * @link https://httpwg.org/specs/rfc9110.html#protocol.version
 * @link https://httpwg.org/specs/rfc9110.html#field.upgrade
 *
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface ProtocolInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * Gets a name of the protocol (e.g., `HTTP`, `websocket`).
     *
     * The name is case-insensitive and is provided in the case
     * it was received or set.
     *
     * @var non-empty-string
     */
    public string $name { get; }

    /**
     * Gets a version of the protocol (e.g., `1.1`, `2`, `x11`).
     *
     * Property contains {@see null} in case of the protocol
     * is defined by its name only.
     *
     * @var non-empty-string|null
     */
    public ?string $version { get; }

    /**
     * Returns the name of the protocol and its version (if any),
     * separated by a slash.
     *
     * @return non-empty-string
     */
    public function __toString(): string;
}
