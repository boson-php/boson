<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers\ParameterizedHeader;

use Boson\Component\Http\Component\Headers\ParameterizedHeader;

interface ParameterizedHeaderFactoryInterface
{
    /**
     * Creates a new {@see ParameterizedHeader} instance from the value
     * of a header, i.e. the text after the name of the header.
     *
     * ```
     * $header = $factory->createHeaderFromString('multipart/form-data; boundary=xyz');
     *
     * assert($header->value === 'multipart/form-data');
     * assert($header->parameters === ['boundary' => 'xyz']);
     * ```
     *
     * Any string is accepted: The part of it that is not
     * a parameter is NOT a part of the result.
     */
    public function createHeaderFromString(\Stringable|string $header): ParameterizedHeader;
}
