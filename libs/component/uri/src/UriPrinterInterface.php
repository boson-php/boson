<?php

declare(strict_types=1);

namespace Boson\Component\Uri;

use Boson\Contracts\Uri\UriInterface;

/**
 * Prints the (encoded) string representation of the URI (or the URL),
 * i.e. defines how the components are combined and how the fragment is
 * percent-encoded, while the authority, the path and the query are
 * printed by the printers of the components.
 *
 * Note: Any implementation of the {@see UriInterface} can be printed,
 *       not only the one which contains the printer.
 *
 * @api
 */
interface UriPrinterInterface
{
    public function print(UriInterface $uri): string;
}
