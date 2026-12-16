<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Component\StatusCode\StatusCodeCategory;
use Boson\Component\Http\Exception\InvalidStatusCodeCategoryException;
use Boson\Component\Http\Exception\InvalidStatusCodeException;
use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;
use Boson\Contracts\Http\Component\StatusCodeInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class StatusCodeTest
{
    public function testPredefinedStatusCodeIsReturned(): void
    {
        Assert::same(StatusCode::of(404), StatusCode::NotFound);
        Assert::same(StatusCode::from(404), StatusCode::NotFound);
        Assert::same(StatusCode::NotFound->code, 404);
        Assert::same(StatusCode::NotFound->reason, 'Not Found');
        Assert::same(StatusCode::NotFound->toInteger(), 404);
        Assert::same((string) StatusCode::NotFound, '404 Not Found');
    }

    public function testGivenStatusCodeIsReturnedAsIs(): void
    {
        $status = new StatusCode(298, 'Custom');

        Assert::same(StatusCode::of($status), $status);
    }

    /**
     * The unknown reason phrase is {@see null}, while
     * the empty string is an empty reason phrase.
     */
    #[DataSet([null, '298'], 'unknown reason')]
    #[DataSet(['', '298'], 'empty reason')]
    #[DataSet(['Custom', '298 Custom'], 'custom reason')]
    public function testNonStandardStatusCodeIsCreated(?string $reason, string $expected): void
    {
        $status = new StatusCode(298, $reason);

        Assert::same($status->code, 298);
        Assert::same($status->reason, $reason);
        Assert::same((string) $status, $expected);
        Assert::null(StatusCode::tryFrom(298));
    }

    public function testNonStandardStatusCodeReasonIsUnknownByDefault(): void
    {
        $status = StatusCode::of(298);

        Assert::same($status->code, 298);
        Assert::null($status->reason);
    }

    public function testStatusCodeWithPredefinedCodeIsCreated(): void
    {
        $status = new StatusCode(404, 'Failure', StatusCodeCategory::ClientError);

        Assert::same($status->code, 404);
        Assert::same($status->reason, 'Failure');
        Assert::same($status->category, StatusCodeCategory::ClientError);
        Assert::same((string) $status, '404 Failure');
        Assert::notSame($status, StatusCode::NotFound);
        Assert::true($status->equals(StatusCode::NotFound));
    }

    public function testNotPassedDataIsNotKnown(): void
    {
        $status = new StatusCode(404);

        Assert::null($status->reason);
        Assert::null($status->category);
    }

    public function testNonStandardStatusCodeIsReused(): void
    {
        $status = StatusCode::of(298);

        Assert::same(StatusCode::of(298), $status);
        Assert::notSame(StatusCode::of(299), $status);
        Assert::notSame(new StatusCode(298), $status);
    }

    public function testUnusedNonStandardStatusCodeIsNotKept(): void
    {
        $reference = \WeakReference::create(StatusCode::of(297));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testNonStandardStatusCodeIsCreatedByFunction(): void
    {
        $status = StatusCode::of(471, static fn(StatusCode $base): StatusCode => new StatusCode(
            code: $base->code,
            reason: 'Custom',
            category: $base->category,
        ));

        Assert::same($status->code, 471);
        Assert::same($status->reason, 'Custom');
        Assert::same($status->category, StatusCodeCategory::ClientError);
        Assert::same(StatusCode::of(471), $status);
    }

    public function testReusedStatusCodeIsNotCreatedAgain(): void
    {
        $status = StatusCode::of(472);

        $actual = StatusCode::of(472, static function (): never {
            Assert::fail('The function must not be called');
        });

        Assert::same($actual, $status);
    }

    public function testPredefinedStatusCodeIsNotReplaced(): void
    {
        $otherwise = static function (): never {
            Assert::fail('The function must not be called');
        };

        $given = new StatusCode(298, 'Custom');

        Assert::same(StatusCode::of(404, $otherwise), StatusCode::NotFound);
        Assert::same(StatusCode::of($given, $otherwise), $given);
    }

    public function testStatusCodeNamesFollowReasonPhrases(): void
    {
        Assert::same(StatusCode::ContentTooLarge->code, 413);
        Assert::same(StatusCode::UnprocessableContent->code, 422);
        Assert::same(StatusCode::Locked->code, 423);
        Assert::same(StatusCode::TooEarly->code, 425);
        Assert::same(StatusCode::NoResponse->code, 444);
        Assert::same(StatusCode::VariantAlsoNegotiates->code, 506);
        Assert::same(StatusCode::InsufficientStorage->code, 507);
        Assert::same(StatusCode::LoopDetected->code, 508);
        Assert::same(StatusCode::NotExtended->code, 510);
        Assert::same(StatusCode::NetworkAuthenticationRequired->code, 511);
    }

    /**
     * The reason phrase does not participate in the comparison.
     */
    public function testStatusCodesAreEqualByCode(): void
    {
        $other = new readonly class implements StatusCodeInterface {
            public int $code;
            public ?string $reason;
            public ?StatusCodeCategoryInterface $category;

            public function __construct()
            {
                $this->code = 200;
                $this->reason = 'Fine';
                $this->category = null;
            }

            public function toInteger(): int
            {
                return $this->code;
            }

            public function equals(mixed $other): bool
            {
                return false;
            }

            public function __toString(): string
            {
                return (string) $this->code;
            }
        };

        Assert::true(StatusCode::Ok->equals($other));
        Assert::same(StatusCode::of($other), $other);
        Assert::false(StatusCode::Ok->equals(StatusCode::Created));
        Assert::false(StatusCode::Ok->equals(200));
    }

    #[DataSet([99], 'below')]
    #[DataSet([1000], 'above')]
    #[DataSet([0], 'zero')]
    #[DataSet([-200], 'negative')]
    public function testStatusCodeOutOfRangeIsRejected(int $code): never
    {
        Expect::exception(InvalidStatusCodeException::class)
            ->withMessageContaining((string) $code);

        StatusCode::of($code);
    }

    #[DataSet([100, StatusCodeCategory::Informational])]
    #[DataSet([199, StatusCodeCategory::Informational])]
    #[DataSet([200, StatusCodeCategory::Successful])]
    #[DataSet([302, StatusCodeCategory::Redirection])]
    #[DataSet([404, StatusCodeCategory::ClientError])]
    #[DataSet([599, StatusCodeCategory::ServerError])]
    #[DataSet([600, StatusCodeCategory::Internal])]
    #[DataSet([700, StatusCodeCategory::Internal])]
    #[DataSet([800, StatusCodeCategory::Internal])]
    #[DataSet([999, StatusCodeCategory::Internal])]
    public function testCategoryIsDefinedByFirstDigit(int $code, StatusCodeCategoryInterface $expected): void
    {
        Assert::same(StatusCode::of($code)->category, $expected);
        Assert::same(StatusCodeCategory::tryFromHttpStatusCode($code), $expected);
        Assert::same(StatusCodeCategory::fromHttpStatusCode($code), $expected);
    }

    /**
     * A code that is not a three-digit integer is not a status code.
     */
    #[DataSet([0])]
    #[DataSet([99])]
    #[DataSet([1000])]
    #[DataSet([-200])]
    public function testCategoryOfInvalidCodeIsNotDefined(int $code): void
    {
        Assert::null(StatusCodeCategory::tryFromHttpStatusCode($code));
    }

    public function testCategoryOfInvalidCodeIsRejected(): never
    {
        Expect::exception(\ValueError::class)
            ->withMessageContaining('1000');

        StatusCodeCategory::fromHttpStatusCode(1000);
    }

    /**
     * The meaning of an internal status code is defined by the one
     * who uses it, so it is not known whether it is an error.
     */
    public function testErrorCategories(): void
    {
        Assert::false(StatusCodeCategory::Informational->isError);
        Assert::false(StatusCodeCategory::Successful->isError);
        Assert::false(StatusCodeCategory::Redirection->isError);
        Assert::true(StatusCodeCategory::ClientError->isError);
        Assert::true(StatusCodeCategory::ServerError->isError);
        Assert::null(StatusCodeCategory::Internal->isError);
    }

    #[DataSet([StatusCodeCategory::Informational, 'Informational'])]
    #[DataSet([StatusCodeCategory::Successful, 'Successful'])]
    #[DataSet([StatusCodeCategory::Redirection, 'Redirection'])]
    #[DataSet([StatusCodeCategory::ClientError, 'Client Error'])]
    #[DataSet([StatusCodeCategory::ServerError, 'Server Error'])]
    #[DataSet([StatusCodeCategory::Internal, 'Internal'])]
    public function testPredefinedCategory(StatusCodeCategoryInterface $category, string $name): void
    {
        Assert::same($category->name, $name);
        Assert::same($category->toString(), $name);
        Assert::same((string) $category, $name);
        Assert::same(StatusCodeCategory::of($name), $category);
        Assert::same(StatusCodeCategory::from($name), $category);
        Assert::true(StatusCodeCategory::isBuiltin($name));
    }

    public function testCategoryCasesAreResolvable(): void
    {
        Assert::count(StatusCodeCategory::cases(), 6);

        foreach (StatusCodeCategory::cases() as $case) {
            Assert::same(StatusCodeCategory::tryFrom($case->name), $case);
        }
    }

    public function testNonStandardCategoryIsCreated(): void
    {
        $category = StatusCodeCategory::of('Custom');

        Assert::same($category->name, 'Custom');
        Assert::null($category->isError);
        Assert::null(StatusCodeCategory::tryFrom('Custom'));
        Assert::false(StatusCodeCategory::isBuiltin('Custom'));
        Assert::same(StatusCodeCategory::of($category), $category);
        Assert::same(StatusCodeCategory::of('Custom'), $category);
        Assert::notSame(StatusCodeCategory::of('Another'), $category);
        Assert::notSame(new StatusCodeCategory('Custom'), $category);
    }

    public function testUnusedNonStandardCategoryIsNotKept(): void
    {
        $reference = \WeakReference::create(StatusCodeCategory::of('Unused'));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testNonStandardCategoryIsCreatedByFunction(): void
    {
        $category = StatusCodeCategory::of('Failure', static fn(StatusCodeCategory $base): StatusCodeCategory => new StatusCodeCategory(
            name: $base->name,
            isError: true,
        ));

        Assert::same($category->name, 'Failure');
        Assert::true($category->isError);
        Assert::same(StatusCodeCategory::of('Failure'), $category);
    }

    public function testReusedCategoryIsNotCreatedAgain(): void
    {
        $category = StatusCodeCategory::of('Reused');

        $actual = StatusCodeCategory::of('Reused', static function (): never {
            Assert::fail('The function must not be called');
        });

        Assert::same($actual, $category);
    }

    public function testPredefinedCategoryIsNotReplaced(): void
    {
        $otherwise = static function (): never {
            Assert::fail('The function must not be called');
        };

        Assert::same(StatusCodeCategory::of('Successful', $otherwise), StatusCodeCategory::Successful);
    }

    public function testCategoryWithPredefinedNameIsCreated(): void
    {
        $category = new StatusCodeCategory('Client Error');

        Assert::null($category->isError);
        Assert::notSame($category, StatusCodeCategory::ClientError);
        Assert::true($category->equals(StatusCodeCategory::ClientError));
    }

    public function testNonStandardCategorySemantics(): void
    {
        Assert::true(new StatusCodeCategory('Failure', isError: true)->isError);
        Assert::false(new StatusCodeCategory('Fine', isError: false)->isError);
    }

    public function testCategoriesAreEqualByName(): void
    {
        Assert::true(new StatusCodeCategory('Custom')->equals(new StatusCodeCategory('Custom', isError: true)));
        Assert::false(new StatusCodeCategory('Custom')->equals(new StatusCodeCategory('custom')));
        Assert::false(StatusCodeCategory::ClientError->equals(StatusCodeCategory::ServerError));
        Assert::false(StatusCodeCategory::Successful->equals('Successful'));
    }

    public function testEmptyCategoryNameIsRejected(): never
    {
        Expect::exception(InvalidStatusCodeCategoryException::class)
            ->withMessage('Status code category name cannot be empty');

        StatusCodeCategory::of('');
    }

    public function testUnknownCategoryIsRejectedByFrom(): never
    {
        Expect::exception(\ValueError::class);

        StatusCodeCategory::from('Custom');
    }

    public function testCategoryIsProvidedByContract(): void
    {
        $status = StatusCode::of(404);

        Assert::instanceOf($status, StatusCodeInterface::class);
        Assert::same($status->category, StatusCodeCategory::ClientError);
        Assert::true($status->category->isError);
    }

    public function testIsBuiltin(): void
    {
        Assert::true(StatusCode::isBuiltin(404));
        Assert::false(StatusCode::isBuiltin(598));
    }

    public function testCasesAreUniqueAndResolvable(): void
    {
        $codes = [];

        foreach (StatusCode::cases() as $case) {
            Assert::same(StatusCode::from($case->code), $case);

            $codes[] = $case->code;
        }

        Assert::same($codes, \array_values(\array_unique($codes)));
    }

    public function testUnknownStatusCodeIsRejectedByFrom(): never
    {
        Expect::exception(\ValueError::class)
            ->withMessageContaining('298 is not');

        StatusCode::from(298);
    }

    /**
     * The line break in the status line allows to inject a header.
     */
    #[DataSet(["OK\r\nSet-Cookie: evil=1"], 'line break')]
    #[DataSet(["OK\0"], 'nul')]
    #[DataSet(["OK\x7F"], 'delete')]
    public function testInvalidReasonPhraseIsRejected(string $reason): void
    {
        try {
            new StatusCode(298, $reason);
        } catch (InvalidStatusCodeException $e) {
            Assert::false(\str_contains($e->getMessage(), $reason));

            return;
        }

        Assert::fail('InvalidStatusCodeException is not thrown');
    }

    /**
     * The warn-codes of the obsolete "Warning" header
     * are not the status codes.
     *
     * @link https://httpwg.org/specs/rfc9111.html#field.warning
     */
    #[DataSet([110])]
    #[DataSet([111])]
    #[DataSet([112])]
    #[DataSet([113])]
    #[DataSet([199])]
    #[DataSet([214])]
    #[DataSet([299])]
    public function testWarnCodeIsNotStatusCode(int $code): void
    {
        Assert::null(StatusCode::tryFrom($code));
    }

    /**
     * The reason phrases are sent in the status line,
     * so they are the printable ASCII characters.
     */
    public function testReasonPhrasesAreAscii(): void
    {
        foreach (StatusCode::cases() as $case) {
            Assert::string((string) $case->reason)->matchesRegex('/^[\x20-\x7E]+$/');
        }

        Assert::same(StatusCode::ImATeapot->reason, "I'm a teapot");
    }
}
