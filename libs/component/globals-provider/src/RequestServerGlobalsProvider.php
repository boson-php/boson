<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider;

use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\UriInterface;
use Psr\Clock\ClockInterface;

/**
 * Provides the values of the request itself: Its method, target,
 * headers and the time it is handled at.
 *
 * ```
 * $server = new RequestServerGlobalsProvider()
 *     ->getServerGlobals($request);
 *
 * echo $server['REQUEST_URI']; // "/path?query=value"
 * ```
 *
 * Note: The query string is the normalized one, so it may differ
 *       from the query string of the original URL byte by byte.
 *
 * Note: The header whose name contains an underscore, the "Proxy" header
 *       and the conflicting values of a single-value header (like the
 *       "Content-Length") are not provided.
 *
 * Note: The "PATH_INFO" is not provided in case of a segment of the path
 *       contains an encoded path separator.
 */
final readonly class RequestServerGlobalsProvider implements ServerGlobalsProviderInterface
{
    /**
     * The ports of the schemes which are not a part of the URL.
     *
     * @var array<non-empty-lowercase-string, int<1, 65535>>
     */
    private const array DEFAULT_PORTS = [
        'http' => 80,
        'https' => 443,
        'ws' => 80,
        'wss' => 443,
    ];

    /**
     * The schemes of the encrypted connections.
     *
     * @var list<non-empty-lowercase-string>
     */
    private const array SECURE_SCHEMES = ['https', 'wss'];

    /**
     * The headers which are provided without the "HTTP_" prefix too.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3875#section-4.1
     *
     * @var list<non-empty-uppercase-string>
     */
    private const array META_HEADERS = ['CONTENT_TYPE', 'CONTENT_LENGTH'];

    /**
     * The headers which allow only one value.
     *
     * @var list<non-empty-uppercase-string>
     */
    private const array SINGLE_VALUE_HEADERS = ['HOST', 'CONTENT_TYPE', 'CONTENT_LENGTH'];

    public function __construct(
        /**
         * The clock of the request time, the system time is used
         * in case of the {@see null}.
         */
        private ?ClockInterface $clock = null,
    ) {}

    public function getServerGlobals(RequestInterface $request): array
    {
        return [
            ...$this->getRequestTime(),
            ...$this->getRequestInfo($request),
            ...$this->getServerInfo($request->url),
            ...$this->getRequestHeaders($request->headers),
        ];
    }

    /**
     * @return array<non-empty-uppercase-string, string>
     */
    private function getRequestInfo(RequestInterface $request): array
    {
        $path = $request->url->path->toString();

        // A request target always starts with a slash, while
        // a path of a URL may be empty or rootless
        if (!$request->url->path->isAbsolute) {
            $path = '/' . $path;
        }

        $query = (string) $request->url->query;
        $target = $path;

        if ($query !== '') {
            $target .= '?' . $query;
        }

        $result = [
            'REQUEST_METHOD' => $request->method->toString(),
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'QUERY_STRING' => $query,
        ];

        $info = $this->tryGetPathInfo($request->url->path);

        if ($info !== null) {
            $result['PATH_INFO'] = $info;
        }

        $result['REQUEST_URI'] = $target;
        // The client of a webview is always the local one
        $result['REMOTE_ADDR'] = '127.0.0.1';

        return $result;
    }

    /**
     * Returns the path which, unlike the request target, is not encoded,
     * or {@see null} in case of it cannot be expressed without the loss
     * of information.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3875#section-4.1.5
     *
     * @return non-empty-string|null
     */
    private function tryGetPathInfo(PathInterface $path): ?string
    {
        $segments = [];

        foreach ($path as $segment) {
            // A decoded segment like the "..%2F..%2Fsecret" would turn into
            // the path that leaves its directory
            if ($segment === '.' || $segment === '..' || \strpbrk($segment, "/\\\0") !== false) {
                return null;
            }

            $segments[] = $segment;
        }

        return '/' . \implode('/', $segments);
    }

    /**
     * @return array<non-empty-uppercase-string, string>
     */
    private function getServerInfo(UriInterface $url): array
    {
        $result = [];
        $scheme = null;

        if ($url->scheme !== null) {
            $scheme = $url->scheme->name;

            $result['REQUEST_SCHEME'] = $scheme;
        }

        if (\in_array($scheme, self::SECURE_SCHEMES, true)) {
            $result['HTTPS'] = 'on';
        }

        $authority = $url->authority;

        if ($authority === null || $authority->host === '') {
            return $result;
        }

        $result['SERVER_NAME'] = $authority->host;
        $result['HTTP_HOST'] = $authority->host;

        $port = $authority->port;

        // Like in the "Host" header, only an explicit port is a part of the host
        if ($port !== null) {
            $result['HTTP_HOST'] .= ':' . $port;
        }

        if ($port === null && $scheme !== null) {
            $port = self::DEFAULT_PORTS[$scheme] ?? null;
        }

        if ($port !== null) {
            $result['SERVER_PORT'] = (string) $port;
        }

        return $result;
    }

    /**
     * @return array<non-empty-uppercase-string, string>
     */
    private function getRequestHeaders(HeadersInterface $headers): array
    {
        $result = [];

        foreach ($headers->toArray() as $name => $values) {
            $name = (string) $name;

            // A name with an underscore gets the key of the one with a hyphen
            // and could replace a trusted header, while the "HTTP_PROXY" is
            // read as the proxy configuration by HTTP clients (httpoxy)
            if ($name === 'proxy' || \str_contains($name, '_')) {
                continue;
            }

            $key = \strtoupper(\strtr($name, '-', '_'));

            if (\in_array($key, self::SINGLE_VALUE_HEADERS, true)) {
                $values = \array_unique($values);

                // The conflicting values cannot be combined into a list
                if (\count($values) !== 1) {
                    continue;
                }
            }

            $value = \implode($this->getSeparator($key), $values);

            $result['HTTP_' . $key] = $value;

            if (\in_array($key, self::META_HEADERS, true)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * Returns the separator of the values of a repeated header.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc9110#section-5.3
     * @link https://datatracker.ietf.org/doc/html/rfc6265#section-5.4
     *
     * @return non-empty-string
     */
    private function getSeparator(string $key): string
    {
        if ($key === 'COOKIE') {
            return '; ';
        }

        return ', ';
    }

    /**
     * @return array{REQUEST_TIME_FLOAT: float, REQUEST_TIME: int}
     */
    private function getRequestTime(): array
    {
        if ($this->clock !== null) {
            return $this->getRequestTimeFromClock($this->clock);
        }

        $microtime = \microtime(true);

        return [
            'REQUEST_TIME_FLOAT' => $microtime,
            'REQUEST_TIME' => (int) $microtime,
        ];
    }

    /**
     * @return array{REQUEST_TIME_FLOAT: float, REQUEST_TIME: int}
     */
    private function getRequestTimeFromClock(ClockInterface $clock): array
    {
        $now = $clock->now();
        $timestamp = $now->getTimestamp();

        return [
            'REQUEST_TIME_FLOAT' => $timestamp + .000_001 * $now->getMicrosecond(),
            'REQUEST_TIME' => $timestamp,
        ];
    }
}
