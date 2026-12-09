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
use Boson\Contracts\Uri\UriInterface;
use Boson\Contracts\Uri\UrlInterface;

/**
 * Implementation of the URL: A URI that ALWAYS contains a scheme.
 *
 * ```
 * echo new Url(Scheme::Https, new Authority('example.com')); // "https://example.com"
 * echo new Url(Scheme::File, new Authority(), new Path(['etc', 'hosts'], true)); // "file:///etc/hosts"
 * echo new Url(new Scheme('about'), path: new Path(['blank'])); // "about:blank"
 * ```
 *
 * Unlike the {@see Uri}, the scheme cannot be removed, so the URL
 * is NOT a subtype of the {@see Uri}. Both implement the
 * {@see UriInterface}, which should be used to accept any of them.
 */
final class Url extends UriBase implements UrlInterface
{
    /**
     * Creates the URL from the components.
     *
     * ```
     * $url = new Url(
     *     scheme: Scheme::Https,
     *     authority: new Authority('example.com'),
     *     path: new Path(['users'], true),
     *     query: new Query(['page' => '2']),
     *     fragment: 'top',
     * );
     *
     * echo $url; // "https://example.com/users?page=2#top"
     * ```
     *
     * The path of a URL with an authority must be empty or absolute, and
     * the path of a URL without an authority cannot start with "//".
     *
     * ```
     * new Url(Scheme::Https, new Authority('example.com'), new Path(['users'])); // IncompatibleUriComponentsException
     * new Url(Scheme::Https, path: new Path(['', 'evil.com'], true));         // IncompatibleUriComponentsException
     * ```
     *
     * The printer defines the string representation, by default the
     * components are combined by the RFC 3986 rules.
     *
     * @throws IncompatibleUriComponentsException in case of the path cannot be
     *         combined with the authority
     */
    public function __construct(
        public readonly SchemeInterface $scheme,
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
     * Returns a copy of the URL with the given scheme.
     *
     * Unlike the {@see Uri::withScheme()}, the scheme cannot be removed.
     *
     * ```
     * $url = new Url(Scheme::Https, new Authority('example.com'));
     *
     * echo $url->withScheme(Scheme::Http); // "http://example.com"
     * ```
     *
     * @api
     */
    public function withScheme(SchemeInterface $scheme): static
    {
        return clone($this, ['scheme' => $scheme]);
    }
}
