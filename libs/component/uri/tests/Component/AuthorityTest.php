<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Exception\InvalidAuthorityException;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class AuthorityTest
{
    public function testConstructorWithHostOnly(): void
    {
        $authority = new Authority('example.com');

        Assert::same($authority->host, 'example.com');
        Assert::null($authority->port);
        Assert::null($authority->userInfo);
        Assert::same($authority->toString(), 'example.com');
        Assert::same((string) $authority, 'example.com');
    }

    public function testConstructorWithHostAndPort(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::same($authority->host, 'example.com');
        Assert::same($authority->port, 8080);
        Assert::null($authority->userInfo);
        Assert::same($authority->toString(), 'example.com:8080');
    }

    public function testConstructorWithHostPortAndUserInfo(): void
    {
        $userInfo = new UserInfo('username', 'password');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::same($authority->userInfo, $userInfo);
        Assert::same($authority->toString(), 'username:password@example.com:8080');
        Assert::same((string) $authority, 'username:password@example.com:8080');
    }

    public function testConstructorWithNamedArguments(): void
    {
        $authority = new Authority(host: 'example.com', userInfo: new UserInfo('username'));

        Assert::null($authority->port);
        Assert::same($authority->toString(), 'username@example.com');
    }

    public function testToStringWithUserInfoWithoutPort(): void
    {
        $authority = new Authority('example.com', null, new UserInfo('username', 'password'));

        Assert::same($authority->toString(), 'username:password@example.com');
    }

    public function testToStringWithUserInfoWithoutPassword(): void
    {
        $authority = new Authority('example.com', 8080, new UserInfo('username'));

        Assert::same($authority->toString(), 'username@example.com:8080');
    }

    public function testEmptyHost(): void
    {
        $authority = new Authority();

        Assert::same($authority->host, '');
        Assert::null($authority->port);
        Assert::same($authority->toString(), '');
    }

    public function testEmptyHostWithUserInfoAndPort(): void
    {
        $authority = new Authority('', 8080, new UserInfo('username'));

        Assert::same($authority->toString(), 'username@:8080');
    }

    public function testUserInfoWithoutCredentialsThrows(): never
    {
        Expect::exception(InvalidAuthorityException::class);

        new Authority('example.com', null, new UserInfo(''));
    }

    #[DataSet([-1], 'negative')]
    #[DataSet([65536], 'too large')]
    public function testPortOutOfRangeThrows(int $port): never
    {
        Expect::exception(InvalidAuthorityException::class);

        new Authority('example.com', $port);
    }

    public function testUserInfoWithPasswordOnlyIsKept(): void
    {
        $authority = new Authority('example.com', null, new UserInfo('', 'password'));

        Assert::true($authority->userInfo !== null);
        Assert::same($authority->toString(), ':password@example.com');
    }

    #[DataSet([0], 'min')]
    #[DataSet([65535], 'max')]
    public function testPortBounds(int $port): void
    {
        $authority = new Authority('example.com', $port);

        Assert::same($authority->port, $port);
        Assert::same($authority->toString(), 'example.com:' . $port);
    }

    #[DataSet(['example-test.com'], 'dash')]
    #[DataSet(['example_test.com'], 'underscore')]
    #[DataSet(['127.0.0.1'], 'ipv4')]
    #[DataSet(['[::1]'], 'ipv6 literal')]
    #[DataSet(['[2001:db8::1]'], 'ipv6 literal with prefix')]
    public function testHost(string $host): void
    {
        $authority = new Authority($host);

        Assert::same($authority->host, $host);
        Assert::same($authority->toString(), $host);
    }

    public function testIpLiteralHostWithPort(): void
    {
        $authority = new Authority('[::1]', 8080);

        Assert::same($authority->toString(), '[::1]:8080');
    }

    public function testEqualsWithSameInstance(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::true($authority->equals($authority));
    }

    public function testEqualsWithIdenticalAuthority(): void
    {
        $authority1 = new Authority('example.com', 8080, new UserInfo('username', 'password'));
        $authority2 = new Authority('example.com', 8080, new UserInfo('username', 'password'));

        Assert::true($authority1->equals($authority2));
        Assert::true($authority2->equals($authority1));
    }

    #[DataSet([['example.com', 8080], ['example.org', 8080]], 'different host')]
    #[DataSet([['example.com', 8080], ['example.com', 9090]], 'different port')]
    #[DataSet([['example.com', null], ['example.com', 8080]], 'port null vs not null')]
    public function testNotEquals(array $first, array $second): void
    {
        $authority1 = new Authority(...$first);
        $authority2 = new Authority(...$second);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    #[DataSet([new UserInfo('user1', 'password'), new UserInfo('user2', 'password')], 'different user')]
    #[DataSet([new UserInfo('username', 'pass1'), new UserInfo('username', 'pass2')], 'different password')]
    #[DataSet([new UserInfo('username', 'password'), new UserInfo('username')], 'password vs no password')]
    #[DataSet([new UserInfo('username', 'password'), null], 'user info vs no user info')]
    public function testNotEqualsByUserInfo(UserInfo $first, ?UserInfo $second): void
    {
        $authority1 = new Authority('example.com', 8080, $first);
        $authority2 = new Authority('example.com', 8080, $second);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithNonAuthority(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::false($authority->equals('example.com:8080'));
        Assert::false($authority->equals(null));
    }

    public function testFrom(): void
    {
        $authority = new Authority('example.com');

        Assert::same(Authority::from($authority), $authority);
    }

    public function testImplementsAuthorityInterface(): void
    {
        Assert::instanceOf(new Authority('example.com'), AuthorityInterface::class);
    }

    public function testToStringEncodesHost(): void
    {
        $authority = new Authority('a b%c');

        Assert::same($authority->host, 'a b%c');
        Assert::same($authority->toString(), 'a%20b%25c');
    }

    public function testToStringKeepsIpLiteralAsIs(): void
    {
        Assert::same(new Authority('[2001:db8::1]', 443)->toString(), '[2001:db8::1]:443');
    }

    public function testWithMethodsReturnChangedCopy(): void
    {
        $authority = new Authority('example.com', 8080);

        $copy = $authority
            ->withHost('example.org')
            ->withPort(null)
            ->withUserInfo(new UserInfo('user', 'pass'));

        Assert::same($authority->toString(), 'example.com:8080');
        Assert::same($copy->toString(), 'user:pass@example.org');
        Assert::null($copy->withUserInfo(null)->userInfo);
    }

    public function testWithPortOutOfRangeThrows(): never
    {
        Expect::exception(InvalidAuthorityException::class);

        new Authority('example.com')->withPort(65536);
    }

    public function testWithUserInfoWithoutCredentialsThrows(): never
    {
        Expect::exception(InvalidAuthorityException::class);

        new Authority('example.com')->withUserInfo(new UserInfo(''));
    }

    public function testJsonSerializeReturnsString(): void
    {
        Assert::same(\json_encode(new Authority('example.com', 8080)), '"example.com:8080"');
    }

    #[DataSet(['[::1]', '[::1]'], 'ipv6')]
    #[DataSet(['[v1.fe80::a+en1]', '[v1.fe80::a+en1]'], 'ipvfuture')]
    #[DataSet(['[fe80::1%eth0]', '[fe80::1%25eth0]'], 'zone id')]
    public function testIpLiteralIsNotEncoded(string $host, string $expected): void
    {
        Assert::same(new Authority($host)->toString(), $expected);
    }

    #[DataSet(['[x]@evil.com]', '%5Bx%5D%40evil.com%5D'], 'at sign')]
    #[DataSet(['[a/b]', '%5Ba%2Fb%5D'], 'slash')]
    #[DataSet(['[a?b#c]', '%5Ba%3Fb%23c%5D'], 'query and fragment')]
    #[DataSet(['[]', '%5B%5D'], 'empty brackets')]
    #[DataSet(['[a][b]', '%5Ba%5D%5Bb%5D'], 'nested brackets')]
    public function testHostWithDelimitersInBracketsIsEncoded(string $host, string $expected): void
    {
        Assert::same(new Authority($host)->toString(), $expected);
    }
}
