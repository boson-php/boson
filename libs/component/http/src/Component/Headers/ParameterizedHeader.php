<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers;

/**
 * A value of a header that is followed by the parameters, like the one
 * of the "Content-Type" or the "Content-Disposition" header.
 *
 * ```
 * // Content-Disposition: form-data; name="field"
 *
 * echo $header->value;              // "form-data"
 * echo $header->parameters['name']; // "field"
 * ```
 *
 * The value and the names of the parameters are case-insensitive,
 * so they are provided in lowercase.
 *
 * @link https://httpwg.org/specs/rfc9110.html#parameter
 *
 * @api
 */
final readonly class ParameterizedHeader
{
    /**
     * The value before the parameters, like a media type
     * or a disposition type.
     *
     * @var lowercase-string
     */
    public string $value;

    /**
     * Note: The keys are NOT always strings, since PHP casts
     *       an integer-like name to an {@see int}.
     *
     * @var array<array-key, string>
     */
    public array $parameters;

    /**
     * @param array<array-key, string> $parameters
     */
    public function __construct(string $value, array $parameters = [])
    {
        $this->value = \strtolower($value);
        $this->parameters = \array_change_key_case($parameters, \CASE_LOWER);
    }
}
