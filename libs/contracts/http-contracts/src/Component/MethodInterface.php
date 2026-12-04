<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Component;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Representation of an HTTP request method.
 *
 * @link https://httpwg.org/specs/rfc9110.html#methods
 *
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface MethodInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * The name of the HTTP method (e.g., `GET`, `POST`, `PUT`, `DELETE`).
     *
     * The value is ALWAYS the same as the result
     * of the {@see toString()} method.
     *
     * @var non-empty-string
     */
    public string $name { get; }

    /**
     * An HTTP method is idempotent if the intended effect on the server of
     * making a single request is the same as the effect of making several
     * identical requests.
     *
     * Property contains {@see null} in case of the method is non-standard
     * and its behaviour is not known.
     *
     * @link https://httpwg.org/specs/rfc9110.html#idempotent.methods
     */
    public ?bool $isIdempotent { get; }

    /**
     * An HTTP method is safe if it doesn't alter the state of the server.
     * In other words, a method is safe if it leads to a read-only operation.
     *
     * Property contains {@see null} in case of the method is non-standard
     * and its behaviour is not known.
     *
     * @link https://httpwg.org/specs/rfc9110.html#safe.methods
     */
    public ?bool $isSafe { get; }

    /**
     * Returns the name of the HTTP method.
     *
     * The result is ALWAYS the same as the result
     * of the {@see toString()} method.
     *
     * @return non-empty-string
     */
    public function __toString(): string;
}
