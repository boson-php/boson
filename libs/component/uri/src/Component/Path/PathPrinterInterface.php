<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Path;

use Boson\Contracts\Uri\Component\PathInterface;

/**
 * Prints the (encoded) string representation of the path, i.e. defines
 * how the (decoded) segments are percent-encoded.
 *
 * Note: Any implementation of the {@see PathInterface} can be printed,
 *       not only the one which contains the printer.
 *
 * @api
 */
interface PathPrinterInterface
{
    public function print(PathInterface $path): string;
}
