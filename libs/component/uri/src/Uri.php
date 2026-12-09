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
 *
 * Use the {@see Url} in case of the scheme is required.
 */
final class Uri extends UriBase
{
    /**
     * Creates the URI reference from the components.
     *
     * ```
     * $uri = new Uri(
     *     scheme: Scheme::Https,
     *     authority: new Authority('example.com'),
     *     path: new Path(['users'], true),
     *     query: new Query(['page' => '2']),
     *     fragment: 'top',
     * );
     *
     * echo $uri; // "https://example.com/users?page=2#top"
     * ```
     *
     * The path of a URI with an authority must be empty or absolute, and
     * the path of a URI without an authority cannot start with "//".
     *
     * ```
     * new Uri(authority: new Authority('example.com'), path: new Path(['users'])); // IncompatibleUriComponentsException
     * new Uri(path: new Path(['', 'evil.com'], true));                          // IncompatibleUriComponentsException
     * ```
     *
     * The printer defines the string representation, by default the
     * components are combined by the RFC 3986 rules.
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
     * Returns a copy of the URI with the given scheme.
     *
     * The {@see null} removes the scheme, i.e. makes the URI a relative
     * reference.
     *
     * ```
     * $uri = new Uri(Scheme::Https, new Authority('example.com'));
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
