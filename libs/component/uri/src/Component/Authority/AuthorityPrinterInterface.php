<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Authority;

use Boson\Contracts\Uri\Component\AuthorityInterface;

/**
 * Prints the (encoded) string representation of the authority.
 *
 * @api
 */
interface AuthorityPrinterInterface
{
    public function print(AuthorityInterface $authority): string;
}
