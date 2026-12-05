<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Exception\InvalidUriComponentException;
use Boson\Contracts\Uri\Component\UserInfoInterface;

final readonly class UserInfo implements UserInfoInterface
{
    /**
     * @var non-empty-string|null
     */
    public ?string $password;

    /**
     * @throws InvalidUriComponentException in case of the password is empty
     */
    public function __construct(
        public string $username,
        #[\SensitiveParameter]
        ?string $password = null,
    ) {
        if ($password === '') {
            throw InvalidUriComponentException::becausePasswordIsEmpty();
        }

        $this->password = $password;
    }

    /**
     * Returns a user info instance from another one.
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

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof UserInfoInterface
                && $other->username === $this->username
                && $other->password === $this->password);
    }

    public function toString(): string
    {
        $result = \rawurlencode($this->username);

        if ($this->password !== null) {
            $result .= ':' . \rawurlencode($this->password);
        }

        return $result;
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
