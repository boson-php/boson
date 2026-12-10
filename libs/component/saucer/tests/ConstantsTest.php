<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\ApplicationEvent;
use Boson\Component\Saucer\Backend;
use Boson\Component\Saucer\PermissionType;
use Boson\Component\Saucer\Policy;
use Boson\Component\Saucer\Saucer;
use Boson\Component\Saucer\SchemeError;
use Boson\Component\Saucer\ScriptTime;
use Boson\Component\Saucer\State;
use Boson\Component\Saucer\Status;
use Boson\Component\Saucer\WebViewEvent;
use Boson\Component\Saucer\WindowDecoration;
use Boson\Component\Saucer\WindowEdge;
use Boson\Component\Saucer\WindowEvent;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

/**
 * Checks that the hand-written constant classes match the enums
 * of the C header embedded in {@see Saucer}.
 */
#[Test]
final class ConstantsTest
{
    /**
     * @var list<class-string>
     */
    private const array CLASSES = [
        ApplicationEvent::class,
        Backend::class,
        PermissionType::class,
        Policy::class,
        SchemeError::class,
        ScriptTime::class,
        State::class,
        Status::class,
        WebViewEvent::class,
        WindowDecoration::class,
        WindowEdge::class,
        WindowEvent::class,
    ];

    /**
     * @return iterable<non-empty-string, array{class-string}>
     */
    public static function classes(): iterable
    {
        foreach (self::CLASSES as $class) {
            yield $class => [$class];
        }
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('classes')]
    public function testConstantsMatchHeader(string $class): void
    {
        $enums = CHeader::enums();

        Assert::notBlank($enums, 'The header does not declare any enum');

        foreach (new \ReflectionClass($class)->getConstants() as $name => $value) {
            Assert::true(\array_key_exists($name, $enums), \sprintf(
                '%s::%s is not declared in the header',
                $class,
                $name,
            ));
            Assert::same($value, $enums[$name], \sprintf(
                '%s::%s differs from the header',
                $class,
                $name,
            ));
        }
    }

    public function testEveryHeaderEnumValueHasConstant(): void
    {
        $declared = [];

        foreach (self::CLASSES as $class) {
            foreach (new \ReflectionClass($class)->getConstants() as $name => $_) {
                $declared[$name] = true;
            }
        }

        $missing = \array_keys(\array_diff_key(CHeader::enums(), $declared));

        Assert::same($missing, []);
    }
}
