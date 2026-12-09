<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Authority;

use Boson\Contracts\Uri\Component\AuthorityInterface;

/**
 * Prints the (encoded) string representation of the authority, i.e.
 * defines how the (decoded) host is percent-encoded and how the parts
 * are combined, while the user info is printed by its own printer.
 *
 * Note: Any implementation of the {@see AuthorityInterface} can be printed,
 *       not only the one which contains the printer.
 *
 * @api
 */
interface AuthorityPrinterInterface
{
    public function print(AuthorityInterface $authority): string;
}
