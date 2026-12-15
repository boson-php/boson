<?php

declare(strict_types=1);

namespace Boson\Component\Uri;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Exception\IncompatibleUriComponentsException;
use Boson\Component\Uri\Internal\UriBase;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;

/**
 * Implementation of the URI reference: Either a URI (with a scheme)
 * or a relative reference (without a scheme).
 *
 * ```
 * echo new Uri(Scheme::Https, new Authority('example.com')); // "https://example.com"
 * echo new Uri(path: new Path(['users'], true));            // "/users"
 * echo new Uri(fragment: 'top');                            // "#top"
 * ```
 */
final class Uri extends UriBase
{
    /**
     * Creates the URI reference from the components.
     *
     * Note: The path of a URI with an authority must be empty or absolute,
     *       and the path of a URI without an authority cannot start with "//".
     *
     * @throws IncompatibleUriComponentsException in case of the path cannot be
     *         combined with the authority
     */
    public function __construct(
        public readonly ?SchemeInterface $scheme = null,
        ?AuthorityInterface $authority = null,
        PathInterface $path = new Path(),
        ?QueryInterface $query = null,
        ?string $fragment = null,
        UriPrinterInterface $printer = new Rfc3986UriPrinter(),
    ) {
        parent::__construct(
            authority: $authority,
            path: $path,
            query: $query,
            fragment: $fragment,
            printer: $printer,
        );
    }

    /**
     * Returns a copy of the URI with the given scheme,
     * the {@see null} removes it.
     *
     * ```
     * echo $uri; // "https://example.com"
     *
     * echo $uri->withScheme(Scheme::Http); // "http://example.com"
     * echo $uri->withScheme(null);         // "//example.com"
     * ```
     *
     * @api
     */
    public function withScheme(?SchemeInterface $scheme): static
    {
        return clone($this, ['scheme' => $scheme]);
    }
}
