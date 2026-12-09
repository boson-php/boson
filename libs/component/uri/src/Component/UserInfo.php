<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Exception\InvalidUserInfoException;
use Boson\Component\Uri\Internal\PercentEncoder;
use Boson\Contracts\Uri\Component\UserInfoInterface;

/**
 * Implementation of the user info subcomponent of the authority.
 *
 * ```
 * $info = new UserInfo('user', 'pass');
 *
 * echo $info; // "user:pass"
 * ```
 *
 * The values are provided decoded, while the string representation
 * is encoded.
 *
 * ```
 * $info = new UserInfo('user:name', 'p@ss');
 *
 * assert($info->username === 'user:name');
 * assert((string) $info === 'user%3Aname:p%40ss');
 * ```
 */
final readonly class UserInfo implements
    UserInfoInterface,
    \JsonSerializable
{
    /**
     * @var non-empty-string|null
     */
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
     * @throws InvalidUserInfoException in case of the password is empty
     */
    public function __construct(
        public string $username,
        #[\SensitiveParameter]
        ?string $password = null,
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
        return [
            'username' => $this->username,
            'password' => $this->password === null ? null : '********',
        ];
    }

    /**
     * Checks whether the given value is a user info with the same
     * (decoded) username and password.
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
     * Returns the (encoded) string representation of the user info.
     *
     * ```
     * assert(new UserInfo('user')->toString() === 'user');
     * assert(new UserInfo('user', 'p@ss')->toString() === 'user:p%40ss');
     * ```
     *
     * The colon delimits the username from the password, so it is
     * encoded in the username only.
     *
     * ```
     * assert(new UserInfo('a:b', 'c:d')->toString() === 'a%3Ab:c:d');
     * ```
     */
    public function toString(): string
    {
        $result = PercentEncoder::username($this->username);

        if ($this->password !== null) {
            $result .= ':' . PercentEncoder::password($this->password);
        }

        return $result;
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
