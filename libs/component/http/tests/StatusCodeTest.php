<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Component\StatusCode\StatusCodeCategory;
use Boson\Component\Http\Exception\InvalidStatusCodeException;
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

    /**
     * The predefined status code is provided by the {@see StatusCode::of()},
     * so there are no "equal" status codes with different reason phrases.
     */
    public function testPredefinedStatusCodeIsRejectedByConstructor(): never
    {
        Expect::exception(InvalidStatusCodeException::class)
            ->withMessageContaining('StatusCode::of()');

        new StatusCode(200, 'Fine');
    }

    /**
     * The same non-standard status code is the same instance, so the status
     * codes provided by the {@see StatusCode::of()} are comparable
     * by the identity.
     */
    public function testNonStandardStatusCodeIsReused(): void
    {
        $status = StatusCode::of(298);

        Assert::same(StatusCode::of(298), $status);
        Assert::notSame(StatusCode::of(299), $status);
    }

    public function testUnusedNonStandardStatusCodeIsNotKept(): void
    {
        $reference = \WeakReference::create(StatusCode::of(297));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    /**
     * The names of the status codes follow the reason
     * phrases of the RFC 9110.
     */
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

            public function __construct()
            {
                $this->code = 200;
                $this->reason = 'Fine';
            }

            public function toInteger(): int
            {
                return $this->code;
            }

            public function equals(mixed $other): bool
            {
                return false;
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
    #[DataSet([600, null])]
    #[DataSet([999, null])]
    public function testCategoryIsDefinedByFirstDigit(int $code, ?StatusCodeCategory $expected): void
    {
        Assert::same(StatusCode::of($code)->category, $expected);
    }

    public function testErrorCategories(): void
    {
        Assert::false(StatusCodeCategory::Informational->isError());
        Assert::false(StatusCodeCategory::Successful->isError());
        Assert::false(StatusCodeCategory::Redirection->isError());
        Assert::true(StatusCodeCategory::ClientError->isError());
        Assert::true(StatusCodeCategory::ServerError->isError());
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
