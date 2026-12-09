<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\UserInfo;

use Boson\Component\Uri\Internal\Printer;
use Boson\Contracts\Uri\Component\UserInfoInterface;

/**
 * Prints the user info with the minimal percent-encoding: The characters
 * allowed by the RFC 3986 are kept as is, while the ":" (the delimiter of
 * the username and the password) is encoded in the username only.
 *
 * ```
 * echo new Rfc3986UserInfoPrinter()->print(new UserInfo('a:b', 'c:d@e')); // "a%3Ab:c:d%40e"
 * ```
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2.1
 *
 * @api
 */
final readonly class Rfc3986UserInfoPrinter extends Printer implements UserInfoPrinterInterface
{
    /**
     * The reserved characters allowed by the "userinfo" rule (the
     * unreserved ones are never encoded), without the ":", which
     * delimits the username from the password.
     *
     * ```
     * userinfo = *( unreserved / pct-encoded / sub-delims / ":" )
     * ```
     *
     * @var list<non-empty-string>
     */
    private const array USERNAME = ['!', '$', '&', "'", '(', ')', '*', '+', ',', ';', '='];

    /**
     * The characters allowed in the password, i.e. after the first ":".
     *
     * @var list<non-empty-string>
     */
    private const array PASSWORD = [...self::USERNAME, ':'];

    public function print(UserInfoInterface $userInfo): string
    {
        $result = self::encode($userInfo->username, self::USERNAME);

        if ($userInfo->password !== null) {
            $result .= ':' . self::encode($userInfo->password, self::PASSWORD);
        }

        return $result;
    }
}
