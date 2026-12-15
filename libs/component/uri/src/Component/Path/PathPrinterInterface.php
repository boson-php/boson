<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Path;

use Boson\Contracts\Uri\Component\PathInterface;

/**
 * Prints the (encoded) string representation of the path.
 *
 * @api
 */
interface PathPrinterInterface
{
    public function print(PathInterface $path): string;
}
