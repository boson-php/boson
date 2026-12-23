<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\UserInfo;
use Boson\Contracts\Uri\Component\UserInfoInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class UserInfoTest
{
    public function testConstructorWithUserOnly(): void
    {
        $userInfo = new UserInfo('username');

        Assert::same($userInfo->user, 'username');
        Assert::null($userInfo->password);
    }

    public function testConstructorWithUserAndPassword(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'password');
    }

    public function testConstructorWithEmptyPassword(): void
    {
        $userInfo = new UserInfo('username', '');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, '');
    }

    public function testToStringWithUserOnly(): void
    {
        $userInfo = new UserInfo('username');

        Assert::same((string) $userInfo, 'username');
        Assert::same($userInfo->toString(), 'username');
    }

    public function testToStringWithUserAndPassword(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::same((string) $userInfo, 'username:password');
        Assert::same($userInfo->toString(), 'username:password');
    }

    public function testToStringWithEmptyPassword(): void
    {
        $userInfo = new UserInfo('username', '');

        Assert::same((string) $userInfo, 'username:');
        Assert::same($userInfo->toString(), 'username:');
    }

    public function testToStringWithSpecialCharactersInUser(): void
    {
        $userInfo = new UserInfo('user-name', 'password');

        Assert::same((string) $userInfo, 'user-name:password');
        Assert::same($userInfo->toString(), 'user-name:password');
    }

    public function testToStringWithSpecialCharactersInPassword(): void
    {
        $userInfo = new UserInfo('username', 'pass-word');

        Assert::same((string) $userInfo, 'username:pass-word');
        Assert::same($userInfo->toString(), 'username:pass-word');
    }

    public function testToStringWithUnderscoresInUser(): void
    {
        $userInfo = new UserInfo('user_name', 'password');

        Assert::same((string) $userInfo, 'user_name:password');
        Assert::same($userInfo->toString(), 'user_name:password');
    }

    public function testToStringWithUnderscoresInPassword(): void
    {
        $userInfo = new UserInfo('username', 'pass_word');

        Assert::same((string) $userInfo, 'username:pass_word');
        Assert::same($userInfo->toString(), 'username:pass_word');
    }

    public function testToStringWithNumbersInUser(): void
    {
        $userInfo = new UserInfo('user123', 'password');

        Assert::same((string) $userInfo, 'user123:password');
        Assert::same($userInfo->toString(), 'user123:password');
    }

    public function testToStringWithNumbersInPassword(): void
    {
        $userInfo = new UserInfo('username', 'pass123');

        Assert::same((string) $userInfo, 'username:pass123');
        Assert::same($userInfo->toString(), 'username:pass123');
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

    public function testEqualsWithDifferentUser(): void
    {
        $userInfo1 = new UserInfo('user1', 'password');
        $userInfo2 = new UserInfo('user2', 'password');

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testEqualsWithDifferentPassword(): void
    {
        $userInfo1 = new UserInfo('username', 'pass1');
        $userInfo2 = new UserInfo('username', 'pass2');

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testEqualsWithPasswordVsNoPassword(): void
    {
        $userInfo1 = new UserInfo('username', 'password');
        $userInfo2 = new UserInfo('username');

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testEqualsWithEmptyPasswordVsNoPassword(): void
    {
        $userInfo1 = new UserInfo('username', '');
        $userInfo2 = new UserInfo('username');

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testEqualsWithEmptyPasswordVsNullPassword(): void
    {
        $userInfo1 = new UserInfo('username', '');
        $userInfo2 = new UserInfo('username', null);

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testEqualsWithDifferentTypes(): void
    {
        $userInfo = new UserInfo('username', 'password');
        $other = 'not a user info';

        Assert::false($userInfo->equals($other));
    }

    public function testEqualsWithNull(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::false($userInfo->equals(null));
    }

    public function testEqualsWithCaseSensitiveUser(): void
    {
        $userInfo1 = new UserInfo('Username', 'password');
        $userInfo2 = new UserInfo('username', 'password');

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testEqualsWithCaseSensitivePassword(): void
    {
        $userInfo1 = new UserInfo('username', 'Password');
        $userInfo2 = new UserInfo('username', 'password');

        Assert::false($userInfo1->equals($userInfo2));
        Assert::false($userInfo2->equals($userInfo1));
    }

    public function testImplementsUserInfoInterface(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::instanceOf($userInfo, UserInfoInterface::class);
    }

    public function testPropertiesAreReadonly(): void
    {
        $userInfo = new UserInfo('username', 'password');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'password');
    }

    public function testEdgeCaseEmptyUser(): void
    {
        $userInfo = new UserInfo('');

        Assert::same($userInfo->user, '');
        Assert::null($userInfo->password);
        Assert::same((string) $userInfo, '');
    }

    public function testEdgeCaseEmptyUserWithPassword(): void
    {
        $userInfo = new UserInfo('', 'password');

        Assert::same($userInfo->user, '');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, ':password');
    }

    public function testEdgeCaseUserWithColon(): void
    {
        $userInfo = new UserInfo('user:name', 'password');

        Assert::same($userInfo->user, 'user:name');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'user:name:password');
    }

    public function testEdgeCasePasswordWithColon(): void
    {
        $userInfo = new UserInfo('username', 'pass:word');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'pass:word');
        Assert::same((string) $userInfo, 'username:pass:word');
    }

    public function testEdgeCaseUserWithAtSign(): void
    {
        $userInfo = new UserInfo('user@name', 'password');

        Assert::same($userInfo->user, 'user@name');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'user@name:password');
    }

    public function testEdgeCasePasswordWithAtSign(): void
    {
        $userInfo = new UserInfo('username', 'pass@word');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'pass@word');
        Assert::same((string) $userInfo, 'username:pass@word');
    }

    public function testEdgeCaseUserWithSlash(): void
    {
        $userInfo = new UserInfo('user/name', 'password');

        Assert::same($userInfo->user, 'user/name');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'user/name:password');
    }

    public function testEdgeCasePasswordWithSlash(): void
    {
        $userInfo = new UserInfo('username', 'pass/word');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'pass/word');
        Assert::same((string) $userInfo, 'username:pass/word');
    }

    public function testEdgeCaseUserWithQuestionMark(): void
    {
        $userInfo = new UserInfo('user?name', 'password');

        Assert::same($userInfo->user, 'user?name');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'user?name:password');
    }

    public function testEdgeCasePasswordWithQuestionMark(): void
    {
        $userInfo = new UserInfo('username', 'pass?word');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'pass?word');
        Assert::same((string) $userInfo, 'username:pass?word');
    }

    public function testEdgeCaseUserWithHash(): void
    {
        $userInfo = new UserInfo('user#name', 'password');

        Assert::same($userInfo->user, 'user#name');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'user#name:password');
    }

    public function testEdgeCasePasswordWithHash(): void
    {
        $userInfo = new UserInfo('username', 'pass#word');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'pass#word');
        Assert::same((string) $userInfo, 'username:pass#word');
    }

    public function testEdgeCaseUserWithSpace(): void
    {
        $userInfo = new UserInfo('user name', 'password');

        Assert::same($userInfo->user, 'user name');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'user name:password');
    }

    public function testEdgeCasePasswordWithSpace(): void
    {
        $userInfo = new UserInfo('username', 'pass word');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'pass word');
        Assert::same((string) $userInfo, 'username:pass word');
    }

    public function testEdgeCaseUserWithUnicode(): void
    {
        $userInfo = new UserInfo('usér', 'password');

        Assert::same($userInfo->user, 'usér');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'usér:password');
    }

    public function testEdgeCasePasswordWithUnicode(): void
    {
        $userInfo = new UserInfo('username', 'päss');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'päss');
        Assert::same((string) $userInfo, 'username:päss');
    }

    public function testEdgeCaseUserWithEmoji(): void
    {
        $userInfo = new UserInfo('user😀name', 'password');

        Assert::same($userInfo->user, 'user😀name');
        Assert::same($userInfo->password, 'password');
        Assert::same((string) $userInfo, 'user😀name:password');
    }

    public function testEdgeCasePasswordWithEmoji(): void
    {
        $userInfo = new UserInfo('username', 'pass😀word');

        Assert::same($userInfo->user, 'username');
        Assert::same($userInfo->password, 'pass😀word');
        Assert::same((string) $userInfo, 'username:pass😀word');
    }
}
