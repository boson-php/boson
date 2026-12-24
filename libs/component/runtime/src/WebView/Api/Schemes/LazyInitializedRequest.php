<?php

declare(strict_types=1);

namespace Boson\WebView\Api\Schemes;

use Boson\Component\Http\Request;
use Boson\Component\Saucer\SaucerInterface;
use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Uri\UriInterface;
use Boson\Internal\BufferedStringReader;
use FFI\CData;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\WebView\Scheme
 */
final class LazyInitializedRequest implements RequestInterface
{
    public MethodInterface $method {
        get => $this->method ??= Request::castMethod($this->fetchRawMethodString());
    }

    public UriInterface $url {
        get => $this->url ??= Request::castUrl($this->fetchRawUriString());
    }

    public HeadersInterface $headers {
        get => $this->headers ??= Request::castHeaders($this->fetchRawHeadersIterable());
    }

    public string $body {
        get => $this->body ??= Request::castBody($this->fetchRawBodyString());
    }

    private readonly BufferedStringReader $strings;

    public function __construct(
        private readonly SaucerInterface $api,
        /**
         * The `saucer_scheme_request*` struct owned by this object,
         * it is released together with the object.
         */
        private readonly CData $ptr,
    ) {
        $this->strings = new BufferedStringReader($this->api);
    }

    /**
     * @return non-empty-string
     */
    private function fetchRawMethodString(): string
    {
        $method = $this->strings->read(function (?CData $buffer, CData $size): void {
            $this->api->saucer_scheme_request_method($this->ptr, $buffer, $size);
        });

        if ($method === '') {
            /** @var non-empty-uppercase-string */
            return (string) Request::DEFAULT_METHOD;
        }

        return $method;
    }

    private function fetchRawUriString(): string
    {
        $url = $this->api->saucer_scheme_request_url($this->ptr);

        try {
            return $this->strings->readUrl($url);
        } finally {
            $this->api->saucer_url_free($url);
        }
    }

    /**
     * The headers are passed by the library as a NUL-delimited
     * list of the "Name: Value" lines.
     *
     * @return iterable<non-empty-string, string>
     */
    private function fetchRawHeadersIterable(): iterable
    {
        $headers = $this->strings->read(function (?CData $buffer, CData $size): void {
            $this->api->saucer_scheme_request_headers($this->ptr, $buffer, $size);
        });

        foreach (\explode("\0", $headers) as $line) {
            $parts = \explode(':', $line, 2);
            $name = \trim($parts[0]);

            if ($name !== '') {
                yield $name => \trim($parts[1] ?? '');
            }
        }
    }

    private function fetchRawBodyString(): string
    {
        $stash = $this->api->saucer_scheme_request_content($this->ptr);

        try {
            $length = $this->api->saucer_stash_size($stash);
            $content = $this->api->saucer_stash_data($stash);

            if ($length === 0 || $content === null) {
                return '';
            }

            return \FFI::string($content, $length);
        } finally {
            $this->api->saucer_stash_free($stash);
        }
    }

    public function __destruct()
    {
        $this->api->saucer_scheme_request_free($this->ptr);
    }
}
