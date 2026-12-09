<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Exception\InvalidUserInfoException;
use Boson\Contracts\Uri\Component\UserInfoInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class UserInfoTest
{
    public function testConstructorWithUserOnly(): void
    {
        $userInfo = new UserInfo('username');

        Assert::same($userInfo->username, 'username');
        Assert::null($userInfo->password);
        Assert::same($userInfo->toString(), 'username');
        Assert::same((string) $userInfo, 'username');
    }

    public function testConstructorWithUserAndPassword(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::same($userInfo->username, 'username');
        Assert::same($userInfo->password, 'password');
        Assert::same($userInfo->toString(), 'username:password');
        Assert::same((string) $userInfo, 'username:password');
    }

    public function testEmptyPasswordThrows(): never
    {
        Expect::exception(InvalidUserInfoException::class);

        new UserInfo('username', '');
    }

    public function testEmptyUser(): void
    {
        $userInfo = new UserInfo('');

        Assert::same($userInfo->username, '');
        Assert::null($userInfo->password);
        Assert::same($userInfo->toString(), '');
    }

    public function testEmptyUserWithPassword(): void
    {
        $userInfo = new UserInfo('', 'password');

        Assert::same($userInfo->username, '');
        Assert::same($userInfo->password, 'password');
        Assert::same($userInfo->toString(), ':password');
    }

    #[DataSet(['user-name_1.0~', 'pass-word_1.0~', 'user-name_1.0~:pass-word_1.0~'], 'unreserved')]
    #[DataSet(['user:name', 'pass:word', 'user%3Aname:pass:word'], 'colon')]
    #[DataSet(['user@name', 'pass@word', 'user%40name:pass%40word'], 'at sign')]
    #[DataSet(['user/name', 'pass/word', 'user%2Fname:pass%2Fword'], 'slash')]
    #[DataSet(['user?name', 'pass?word', 'user%3Fname:pass%3Fword'], 'question mark')]
    #[DataSet(['user#name', 'pass#word', 'user%23name:pass%23word'], 'hash')]
    #[DataSet(['user name', 'pass word', 'user%20name:pass%20word'], 'space')]
    #[DataSet(['usér', 'päss', 'us%C3%A9r:p%C3%A4ss'], 'unicode')]
    #[DataSet(['user😀name', 'pass😀word', 'user%F0%9F%98%80name:pass%F0%9F%98%80word'], 'emoji')]
    public function testValuesAreDecodedAndStringIsEncoded(string $user, string $password, string $expected): void
    {
        $userInfo = new UserInfo($user, $password);

        Assert::same($userInfo->username, $user);
        Assert::same($userInfo->password, $password);
        Assert::same($userInfo->toString(), $expected);
        Assert::same((string) $userInfo, $expected);
    }

    public function testEqualsWithSameInstance(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::true($userInfo->equals($userInfo));
    }

    public function testEqualsWithIdenticalUserInfo(): void
    {
        $userInfo1 = new UserInfo('username', 'password');
        $userInfo2 = new UserInfo('username', 'password');

        Assert::true($userInfo1->equals($userInfo2));
        Assert::true($userInfo2->equals($userInfo1));
    }

    #[DataSet([['user1', 'password'], ['user2', 'password']], 'different user')]
    #[DataSet([['username', 'pass1'], ['username', 'pass2']], 'different password')]
    #[DataSet([['username', 'password'], ['username', null]], 'password vs no password')]
    #[DataSet([['Username', 'password'], ['username', 'password']], 'case-sensitive user')]
    #[DataSet([['username', 'Password'], ['username', 'password']], 'case-sensitive password')]
    public function testNotEquals(array $first, array $second): void
    {
        $userInfo1 = new UserInfo(...$first);
        $userInfo2 = new UserInfo(...$second);

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testEqualsWithNonUserInfo(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::false($userInfo->equals('username:password'));
        Assert::false($userInfo->equals(null));
    }

    public function testFrom(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::same(UserInfo::from($userInfo), $userInfo);
    }

    public function testImplementsUserInfoInterface(): void
    {
        Assert::instanceOf(new UserInfo('username'), UserInfoInterface::class);
    }

    public function testPasswordIsHiddenFromDump(): void
    {
        $dump = \print_r(new UserInfo('user', 'secret'), true);

        Assert::false(\str_contains($dump, 'secret'));
        Assert::true(\str_contains($dump, 'user'));
    }

    public function testJsonSerializeReturnsString(): void
    {
        Assert::same(\json_encode(new UserInfo('user', 'pass')), '"user:pass"');
    }
}
