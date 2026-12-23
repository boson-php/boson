<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests\MultipartFormData;

use Boson\Component\Http\Body\MultipartFormData\FormDataBoundary;
use Boson\Component\Http\Body\MultipartFormData\FormDataBoundaryFactory;
use Testo\Assert;
use Testo\Test;

#[Test]
final class FormDataBoundaryFactoryTest
{
    public function testCreateFromSimpleBoundary(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary=ExampleBosonBoundary',
            );

        Assert::notNull($boundary);
        Assert::instanceOf($boundary, FormDataBoundary::class);
        Assert::same($boundary->value, 'ExampleBosonBoundary');
        Assert::same($boundary->segment, '--ExampleBosonBoundary');
        Assert::same($boundary->end, '--ExampleBosonBoundary--');
    }

    public function testCreateFromQuotedBoundary(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary="ExampleBosonBoundary"',
            );

        Assert::notNull($boundary);
        Assert::instanceOf($boundary, FormDataBoundary::class);
        Assert::same($boundary->value, 'ExampleBosonBoundary');
    }

    public function testCreateFromBoundaryWithAdditionalParams(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary=ExampleBosonBoundary; charset=UTF-8',
            );

        Assert::notNull($boundary);
        Assert::instanceOf($boundary, FormDataBoundary::class);
        Assert::same($boundary->value, 'ExampleBosonBoundary');
    }

    public function testCreateFromQuotedBoundaryWithAdditionalParams(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary="ExampleBosonBoundary"; charset=UTF-8',
            );

        Assert::notNull($boundary);
        Assert::instanceOf($boundary, FormDataBoundary::class);
        Assert::same($boundary->value, 'ExampleBosonBoundary');
    }

    public function testCreateFromMissingBoundary(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; charset=UTF-8',
            );

        Assert::null($boundary);
    }

    public function testCreateFromEmptyBoundary(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary=',
            );

        Assert::null($boundary);
    }

    public function testCreateFromEmptyQuotedBoundary(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary=""',
            );

        Assert::null($boundary);
    }

    public function testCreateFromUnclosedQuotedBoundary(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary="ExampleBosonBoundary',
            );

        Assert::null($boundary);
    }

    public function testCreateFromInvalidContentType(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'application/json',
            );

        Assert::null($boundary);
    }

    public function testCreateFromBoundaryWithSpaces(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary= ExampleBosonBoundary ',
            );

        Assert::notNull($boundary);
        Assert::instanceOf($boundary, FormDataBoundary::class);
        Assert::same($boundary->value, 'ExampleBosonBoundary');
    }

    public function testCreateFromQuotedBoundaryWithSpaces(): void
    {
        $boundary = new FormDataBoundaryFactory()
            ->tryCreateFromContentType(
                'multipart/form-data; boundary=" ExampleBosonBoundary "',
            );

        Assert::notNull($boundary);
        Assert::instanceOf($boundary, FormDataBoundary::class);
        Assert::same($boundary->value, 'ExampleBosonBoundary');
    }
}
