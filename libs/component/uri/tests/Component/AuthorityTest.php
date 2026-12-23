<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Testo\Assert;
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
        Assert::null($authority->user);
        Assert::null($authority->password);
    }

    public function testConstructorWithHostAndPort(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::same($authority->host, 'example.com');
        Assert::same($authority->port, 8080);
        Assert::null($authority->userInfo);
        Assert::null($authority->user);
        Assert::null($authority->password);
    }

    public function testConstructorWithHostPortAndUserInfo(): void
    {
        $userInfo = new UserInfo('username', 'password');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::same($authority->host, 'example.com');
        Assert::same($authority->port, 8080);
        Assert::same($authority->userInfo, $userInfo);
        Assert::same($authority->user, 'username');
        Assert::same($authority->password, 'password');
    }

    public function testConstructorWithHostAndUserInfoWithoutPort(): void
    {
        $userInfo = new UserInfo('username', 'password');
        $authority = new Authority('example.com', null, $userInfo);

        Assert::same($authority->host, 'example.com');
        Assert::null($authority->port);
        Assert::same($authority->userInfo, $userInfo);
        Assert::same($authority->user, 'username');
        Assert::same($authority->password, 'password');
    }

    public function testConstructorWithUserInfoWithoutPassword(): void
    {
        $userInfo = new UserInfo('username');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::same($authority->host, 'example.com');
        Assert::same($authority->port, 8080);
        Assert::same($authority->userInfo, $userInfo);
        Assert::same($authority->user, 'username');
        Assert::null($authority->password);
    }

    public function testToStringWithHostOnly(): void
    {
        $authority = new Authority('example.com');

        Assert::same((string) $authority, 'example.com');
        Assert::same($authority->toString(), 'example.com');
    }

    public function testToStringWithHostAndPort(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::same((string) $authority, 'example.com:8080');
        Assert::same($authority->toString(), 'example.com:8080');
    }

    public function testToStringWithHostPortAndUserInfo(): void
    {
        $userInfo = new UserInfo('username', 'password');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::same((string) $authority, 'username:password@example.com:8080');
        Assert::same($authority->toString(), 'username:password@example.com:8080');
    }

    public function testToStringWithHostAndUserInfoWithoutPort(): void
    {
        $userInfo = new UserInfo('username', 'password');
        $authority = new Authority('example.com', null, $userInfo);

        Assert::same((string) $authority, 'username:password@example.com');
        Assert::same($authority->toString(), 'username:password@example.com');
    }

    public function testToStringWithUserInfoWithoutPassword(): void
    {
        $userInfo = new UserInfo('username');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::same((string) $authority, 'username@example.com:8080');
        Assert::same($authority->toString(), 'username@example.com:8080');
    }

    public function testEqualsWithSameInstance(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::true($authority->equals($authority));
    }

    public function testEqualsWithIdenticalAuthority(): void
    {
        $authority1 = new Authority('example.com', 8080);
        $authority2 = new Authority('example.com', 8080);

        Assert::true($authority1->equals($authority2));
        Assert::true($authority2->equals($authority1));
    }

    public function testEqualsWithDifferentHost(): void
    {
        $authority1 = new Authority('example.com', 8080);
        $authority2 = new Authority('example.org', 8080);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithDifferentPort(): void
    {
        $authority1 = new Authority('example.com', 8080);
        $authority2 = new Authority('example.com', 9090);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithDifferentPortNullVsNotNull(): void
    {
        $authority1 = new Authority('example.com', null);
        $authority2 = new Authority('example.com', 8080);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithDifferentUserInfo(): void
    {
        $userInfo1 = new UserInfo('user1', 'pass1');
        $userInfo2 = new UserInfo('user2', 'pass2');
        $authority1 = new Authority('example.com', 8080, $userInfo1);
        $authority2 = new Authority('example.com', 8080, $userInfo2);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithUserInfoVsNoUserInfo(): void
    {
        $userInfo = new UserInfo('username', 'password');
        $authority1 = new Authority('example.com', 8080, $userInfo);
        $authority2 = new Authority('example.com', 8080);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithIdenticalUserInfo(): void
    {
        $userInfo1 = new UserInfo('username', 'password');
        $userInfo2 = new UserInfo('username', 'password');
        $authority1 = new Authority('example.com', 8080, $userInfo1);
        $authority2 = new Authority('example.com', 8080, $userInfo2);

        Assert::true($authority1->equals($authority2));
        Assert::true($authority2->equals($authority1));
    }

    public function testEqualsWithDifferentTypes(): void
    {
        $authority = new Authority('example.com', 8080);
        $other = 'not an authority';

        Assert::false($authority->equals($other));
    }

    public function testEqualsWithNull(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::false($authority->equals(null));
    }

    public function testEqualsWithUserInfoHavingDifferentUser(): void
    {
        $userInfo1 = new UserInfo('user1', 'password');
        $userInfo2 = new UserInfo('user2', 'password');
        $authority1 = new Authority('example.com', 8080, $userInfo1);
        $authority2 = new Authority('example.com', 8080, $userInfo2);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithUserInfoHavingDifferentPassword(): void
    {
        $userInfo1 = new UserInfo('username', 'pass1');
        $userInfo2 = new UserInfo('username', 'pass2');
        $authority1 = new Authority('example.com', 8080, $userInfo1);
        $authority2 = new Authority('example.com', 8080, $userInfo2);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testEqualsWithUserInfoHavingPasswordVsNoPassword(): void
    {
        $userInfo1 = new UserInfo('username', 'password');
        $userInfo2 = new UserInfo('username');
        $authority1 = new Authority('example.com', 8080, $userInfo1);
        $authority2 = new Authority('example.com', 8080, $userInfo2);

        Assert::false($authority1->equals($authority2));
        Assert::false($authority2->equals($authority1));
    }

    public function testImplementsAuthorityInterface(): void
    {
        $authority = new Authority('example.com');

        Assert::instanceOf($authority, AuthorityInterface::class);
    }

    public function testPropertiesAreReadonly(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::same($authority->host, 'example.com');
        Assert::same($authority->port, 8080);
        Assert::null($authority->userInfo);
    }

    public function testUserPropertyDelegatesToUserInfo(): void
    {
        $userInfo = new UserInfo('testuser', 'testpass');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::same($authority->user, 'testuser');
    }

    public function testPasswordPropertyDelegatesToUserInfo(): void
    {
        $userInfo = new UserInfo('testuser', 'testpass');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::same($authority->password, 'testpass');
    }

    public function testUserPropertyReturnsNullWhenNoUserInfo(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::null($authority->user);
    }

    public function testPasswordPropertyReturnsNullWhenNoUserInfo(): void
    {
        $authority = new Authority('example.com', 8080);

        Assert::null($authority->password);
    }

    public function testPasswordPropertyReturnsNullWhenUserInfoHasNoPassword(): void
    {
        $userInfo = new UserInfo('testuser');
        $authority = new Authority('example.com', 8080, $userInfo);

        Assert::null($authority->password);
    }

    public function testEdgeCasePortZero(): void
    {
        $authority = new Authority('example.com', 0);

        Assert::same($authority->port, 0);
        Assert::same((string) $authority, 'example.com:0');
    }

    public function testEdgeCasePortMaxValue(): void
    {
        $authority = new Authority('example.com', 65535);

        Assert::same($authority->port, 65535);
        Assert::same((string) $authority, 'example.com:65535');
    }

    public function testEdgeCaseEmptyHost(): void
    {
        $authority = new Authority('');

        Assert::same($authority->host, '');
        Assert::same((string) $authority, '');
    }

    public function testEdgeCaseHostWithSpecialCharacters(): void
    {
        $authority = new Authority('example-test.com');

        Assert::same($authority->host, 'example-test.com');
        Assert::same((string) $authority, 'example-test.com');
    }

    public function testEdgeCaseHostWithUnderscores(): void
    {
        $authority = new Authority('example_test.com');

        Assert::same($authority->host, 'example_test.com');
        Assert::same((string) $authority, 'example_test.com');
    }
}
