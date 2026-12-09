<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Component\UserInfo\Rfc3986UserInfoPrinter;
use Boson\Component\Uri\Component\UserInfo\UserInfoPrinterInterface;
use Boson\Component\Uri\Exception\InvalidUserInfoException;
use Boson\Contracts\Uri\Component\UserInfoInterface;

/**
 * Implementation of the user info subcomponent of the authority.
 *
 * ```
 * $info = new UserInfo('user', 'pass');
 *
 * echo $info; // "user:pass"
 * ```
 */
final readonly class UserInfo implements
    UserInfoInterface,
    \JsonSerializable
{
    /**
     * @var non-empty-string
     */
    private const string PASSWORD_PLACEHOLDER = '*redacted*';

    public ?string $password;

    /**
     * Creates the user info from the (decoded) username and password.
     *
     * ```
     * echo new UserInfo('user');         // "user"
     * echo new UserInfo('user', 'pass'); // "user:pass"
     * echo new UserInfo('', 'pass');     // ":pass"
     * ```
     *
     * The password cannot be empty, use {@see null} for a missing password.
     *
     * ```
     * new UserInfo('user', ''); // InvalidUserInfoException
     * ```
     *
     * The printer defines the string representation, by default the
     * values are encoded with the minimal percent-encoding.
     *
     * @throws InvalidUserInfoException in case of the password is empty
     */
    public function __construct(
        public string $username,
        #[\SensitiveParameter]
        ?string $password = null,
        private UserInfoPrinterInterface $printer = new Rfc3986UserInfoPrinter(),
    ) {
        if ($password === '') {
            throw InvalidUserInfoException::becausePasswordIsEmpty();
        }

        $this->password = $password;
    }

    /**
     * Returns a user info instance from another implementation
     * of the {@see UserInfoInterface}.
     *
     * The instance of this class is returned as is.
     *
     * ```
     * $info = UserInfo::from($otherInfo);
     *
     * assert($info instanceof UserInfo);
     * assert($info->equals($otherInfo));
     * ```
     *
     * @api
     */
    public static function from(UserInfoInterface $info): self
    {
        if ($info instanceof self) {
            return $info;
        }

        return new self($info->username, $info->password);
    }

    /**
     * Returns a copy of the user info with the given printer.
     *
     * @api
     */
    public function withPrinter(UserInfoPrinterInterface $printer): self
    {
        return clone($this, ['printer' => $printer]);
    }

    /**
     * Hides the password from the dumps (e.g. {@see var_dump()}).
     *
     * ```
     * var_dump(new UserInfo('user', 'pass'));
     *
     * // object(UserInfo)#1 (2) {
     * //   ["username"]=> string(4) "user"
     * //   ["password"]=> string(8) "********"
     * // }
     * ```
     *
     * Note: Only the {@see var_dump()} and the {@see print_r()} are covered.
     *       The {@see var_export()}, the {@see serialize()}, the
     *       {@see toString()} and the {@see jsonSerialize()} still contain
     *       the password: The last two since it is a part of the URI.
     *
     * @return array{username: string, password: non-empty-string|null}
     */
    public function __debugInfo(): array
    {
        $password = $this->password;

        if ($password !== null) {
            $password = self::PASSWORD_PLACEHOLDER;
        }

        return [
            'username' => $this->username,
            'password' => $password,
        ];
    }

    /**
     * Checks whether the given value is a user info with the same
     * (decoded) username and password. The printer is NOT compared,
     * since it defines the representation only.
     *
     * ```
     * $info = new UserInfo('user', 'pass');
     *
     * assert($info->equals(new UserInfo('user', 'pass')) === true);
     * assert($info->equals(new UserInfo('user')) === false);
     * assert($info->equals('user:pass') === false);
     * ```
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof UserInfoInterface
                && $other->username === $this->username
                && $other->password === $this->password);
    }

    /**
     * Returns the (encoded) string representation of the user info,
     * defined by the printer.
     *
     * ```
     * assert(new UserInfo('user')->toString() === 'user');
     * assert(new UserInfo('user', 'p@ss')->toString() === 'user:p%40ss');
     * ```
     */
    public function toString(): string
    {
        return $this->printer->print($this);
    }

    /**
     * Returns the (encoded) string representation of the user info
     * for the {@see \json_encode()}.
     *
     * ```
     * echo json_encode(new UserInfo('user', 'pass')); // "user:pass"
     * ```
     */
    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
