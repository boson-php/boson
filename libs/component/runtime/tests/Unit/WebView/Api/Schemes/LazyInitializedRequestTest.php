<?php

declare(strict_types=1);

namespace Boson\Tests\Unit\WebView\Api\Schemes;

use Boson\Component\Saucer\SaucerTestingStub;
use Boson\WebView\Api\Schemes\LazyInitializedRequest;
use FFI\CData;
use Testo\Assert;
use Testo\Test;

#[Test]
final class LazyInitializedRequestTest
{
    private function createSaucer(): SaucerTestingStub
    {
        $saucer = new SaucerTestingStub();

        $saucer->addDefaultMethod('new', static fn(string $type): CData => \FFI::cdef()->new($type));
        $saucer->addDefaultMethod('saucer_scheme_request_free');

        return $saucer;
    }

    /**
     * Returns a handler of a function, which writes the string
     * into the buffer passed after the request pointer.
     *
     * @return \Closure(CData, CData|null, CData): void
     */
    private function createStringWriter(string $string): \Closure
    {
        return static function (CData $_, ?CData $buffer, CData $size) use ($string): void {
            $size[0] = \strlen($string);

            if ($buffer !== null) {
                \FFI::memcpy($buffer, $string, \strlen($string));
            }
        };
    }

    private function createRequest(SaucerTestingStub $saucer): LazyInitializedRequest
    {
        return new LazyInitializedRequest($saucer, \FFI::cdef()->new('int'));
    }

    public function testHeadersAreSplitByNul(): void
    {
        $saucer = $this->createSaucer();
        $saucer->addDefaultMethod('saucer_scheme_request_headers', $this->createStringWriter(
            "Accept: text/html\0X-Time: 12:30:00\0X-Empty:\0 X-Spaced :  value ",
        ));

        $headers = $this->createRequest($saucer)->headers;

        Assert::same($headers->first('accept'), 'text/html');
        Assert::same($headers->first('x-time'), '12:30:00');
        Assert::same($headers->first('x-empty'), '');
        Assert::same($headers->first('x-spaced'), 'value');
    }

    public function testHeadersMayBeEmpty(): void
    {
        $saucer = $this->createSaucer();
        $saucer->addDefaultMethod('saucer_scheme_request_headers', $this->createStringWriter(''));

        Assert::same($this->createRequest($saucer)->headers->count(), 0);
    }

    public function testMethodIsRead(): void
    {
        $saucer = $this->createSaucer();
        $saucer->addDefaultMethod('saucer_scheme_request_method', $this->createStringWriter('POST'));

        Assert::same((string) $this->createRequest($saucer)->method, 'POST');
    }

    public function testEmptyMethodIsReplacedByDefault(): void
    {
        $saucer = $this->createSaucer();
        $saucer->addDefaultMethod('saucer_scheme_request_method', $this->createStringWriter(''));

        Assert::same((string) $this->createRequest($saucer)->method, 'GET');
    }

    public function testUrlIsReadAndReleased(): void
    {
        $released = 0;

        $saucer = $this->createSaucer();
        $saucer->addDefaultMethod('saucer_scheme_request_url', static fn(): CData => \FFI::cdef()->new('int'));
        $saucer->addDefaultMethod('saucer_url_string', $this->createStringWriter('app://host/path?a=1'));
        $saucer->addDefaultMethod('saucer_url_free', static function () use (&$released): void {
            ++$released;
        });

        Assert::same((string) $this->createRequest($saucer)->url, 'app://host/path?a=1');
        Assert::same($released, 1);
    }

    public function testBodyIsReadBySizeAndReleased(): void
    {
        $body = "binary \0 body";
        $released = 0;

        $content = \FFI::cdef()->new('char[' . \strlen($body) . ']');
        \FFI::memcpy($content, $body, \strlen($body));

        $saucer = $this->createSaucer();
        $saucer->addDefaultMethod('saucer_scheme_request_content', static fn(): CData => \FFI::cdef()->new('int'));
        $saucer->addDefaultMethod('saucer_stash_size', static fn(): int => \strlen($body));
        $saucer->addDefaultMethod('saucer_stash_data', static fn(): CData => $content);
        $saucer->addDefaultMethod('saucer_stash_free', static function () use (&$released): void {
            ++$released;
        });

        Assert::same($this->createRequest($saucer)->body, $body);
        Assert::same($released, 1);
    }

    public function testRequestIsReleasedWithObject(): void
    {
        $released = 0;

        $saucer = $this->createSaucer();
        $saucer->addDefaultMethod('saucer_scheme_request_free', static function () use (&$released): void {
            ++$released;
        });

        $request = $this->createRequest($saucer);

        Assert::same($released, 0);

        unset($request);

        Assert::same($released, 1);
    }
}
