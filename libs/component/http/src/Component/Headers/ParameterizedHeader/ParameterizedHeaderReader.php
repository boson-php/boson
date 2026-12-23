<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers\ParameterizedHeader;

use Boson\Component\Http\Component\Headers\HeaderReaderInterface;
use Boson\Component\Http\Component\Headers\ParameterizedHeader;
use Boson\Contracts\Http\Component\HeadersInterface;

/**
 * Reads a header that is followed by the parameters, like
 * the "Content-Type" or the "Content-Disposition" one.
 *
 * ```
 * // Content-Type: text/html; charset=utf-8
 *
 * $contentType = new ParameterizedHeaderReader('content-type')
 *     ->read($request->headers);
 *
 * echo $contentType?->value;                 // "text/html"
 * echo $contentType?->parameters['charset']; // "utf-8"
 * ```
 *
 * Note: The first one of the values of the header is used.
 *
 * @api
 *
 * @template-implements HeaderReaderInterface<ParameterizedHeader>
 */
final readonly class ParameterizedHeaderReader implements HeaderReaderInterface
{
    public function __construct(
        /**
         * The case-insensitive name of the header to read.
         */
        private string $name,
        private ParameterizedHeaderFactoryInterface $factory = new Rfc9110ParameterizedHeaderFactory(),
    ) {}

    public function read(HeadersInterface $headers): ?ParameterizedHeader
    {
        $value = $headers->first($this->name);

        if ($value === null) {
            return null;
        }

        return $this->factory->createHeaderFromString($value);
    }
}
