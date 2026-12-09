<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\UserInfo;

use Boson\Contracts\Uri\Component\UserInfoInterface;

/**
 * Prints the (encoded) string representation of the user info, i.e.
 * defines how the (decoded) username and password are percent-encoded.
 *
 * Note: Any implementation of the {@see UserInfoInterface} can be printed,
 *       not only the one which contains the printer.
 *
 * @api
 */
interface UserInfoPrinterInterface
{
    public function print(UserInfoInterface $userInfo): string;
}
