<?php

declare(strict_types=1);

namespace Boson\Component\Uri;

use Boson\Contracts\Uri\UriInterface;

/**
 * Prints the (encoded) string representation of the URI (or the URL).
 *
 * @api
 */
interface UriPrinterInterface
{
    public function print(UriInterface $uri): string;
}
