<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\UserInfo;

use Boson\Contracts\Uri\Component\UserInfoInterface;

/**
 * Prints the (encoded) string representation of the user info.
 *
 * @api
 */
interface UserInfoPrinterInterface
{
    public function print(UserInfoInterface $userInfo): string;
}
