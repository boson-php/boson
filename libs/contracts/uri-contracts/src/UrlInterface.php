<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri;

use Boson\Contracts\Uri\Component\SchemeInterface;

/**
 * Value object representing URL.
 *
 * Unlike the {@see UriInterface URI reference}, a URL is never relative
 * and ALWAYS contains a {@see $scheme} component. The rest of components
 * keep the same optionality as in the URI.
 *
 * ```
 * https://example.com/path     // scheme + authority + path
 * file:///etc/hosts            // scheme + authority (empty host) + path
 * about:blank                  // scheme + path
 * data:text/plain,hello        // scheme + path
 * mailto:user@example.com      // scheme + path
 * ```
 *
 * The following URI references are NOT a URL, since they are meaningless
 * without a base URL relative to which they should be resolved:
 *
 * ```
 * //example.com/path           // authority + path
 * /path?key=value              // path + query
 * ../path                      // path
 * #fragment                    // (empty) path + fragment
 * ```
 *
 * Note: A URI with a defined scheme is NOT necessarily an instance of
 *       the {@see UrlInterface}. To check whether a URI is relative,
 *       the {@see UriInterface::$scheme} should be compared with {@see null}.
 *
 * Note: The set of components and their types make it possible to describe
 *       a URL record (for example, the WHATWG URL Standard). However,
 *       the interface does NOT guarantee compliance with any specification:
 *       The rules of parsing, validation, normalization, comparison and
 *       encoding are defined by the implementation.
 *
 * @link https://url.spec.whatwg.org/#concept-url
 */
interface UrlInterface extends UriInterface
{
    /**
     * Gets the scheme of this {@see UrlInterface}.
     *
     * Unlike the {@see UriInterface::$scheme}, the scheme of the URL is
     * required and cannot be {@see null}.
     *
     * ```
     * echo $url; // "http://example.com"
     *
     * assert((string) $url->scheme === 'http');
     * ```
     *
     * ```
     * echo $url; // "about:blank"
     *
     * assert((string) $url->scheme === 'about');
     * ```
     *
     * @link https://url.spec.whatwg.org/#concept-url-scheme
     */
    public SchemeInterface $scheme { get; }
}
