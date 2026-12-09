<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Component\Path;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Path\PathPrinterInterface;
use Boson\Component\Uri\Component\Path\Rfc3986PathPrinter;
use Boson\Component\Uri\Factory\Exception\InvalidUriComponentException;
use Boson\Contracts\Uri\Factory\Component\UriPathFactoryInterface;

/**
 * Creates the {@see Path} from its (encoded) string representation as is,
 * including the empty segments.
 *
 * The path is split by the slash ("/") character BEFORE the segments are
 * decoded, so the encoded slash ("%2F") stays inside its segment.
 *
 * ```
 * $path = new Rfc3986PathFactory()->createPathFromString('/a%2Fb//c');
 *
 * assert($path->at(0) === 'a/b');
 * assert($path->at(1) === '');
 * assert($path->at(2) === 'c');
 * ```
 *
 * Only the delimiters of the following components ("?" and "#") are
 * rejected, any other character is accepted as is, and an invalid
 * percent-encoding (e.g. "%zz") is kept literally.
 *
 * ```
 * new Rfc3986PathFactory()->createPathFromString('/a?b'); // InvalidUriComponentException
 * ```
 *
 * @api
 */
final readonly class Rfc3986PathFactory implements UriPathFactoryInterface
{
    public function __construct(
        /**
         * The printer of the created paths.
         */
        private PathPrinterInterface $printer = new Rfc3986PathPrinter(),
    ) {}

    /**
     * @throws InvalidUriComponentException in case of the path contains
     *         the "?" or "#" delimiter
     */
    public function createPathFromString(\Stringable|string $path): Path
    {
        $path = (string) $path;

        $delimiter = \strpbrk($path, '?#');

        if ($delimiter !== false) {
            throw InvalidUriComponentException::becausePathContainsDelimiter($delimiter[0]);
        }

        if ($path === '') {
            return new Path(printer: $this->printer);
        }

        $isAbsolute = $path[0] === '/';

        if ($isAbsolute) {
            $path = \substr($path, 1);
        }

        // Note: The root path ("/") is a single empty segment
        $segments = \explode('/', $path);

        return new Path(\array_map(\rawurldecode(...), $segments), $isAbsolute, $this->printer);
    }
}
