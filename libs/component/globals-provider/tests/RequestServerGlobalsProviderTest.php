<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests;

use Boson\Component\GlobalsProvider\RequestServerGlobalsProvider;
use Boson\Component\GlobalsProvider\Tests\Stub\FrozenClock;
use Boson\Component\Http\Request;
use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Url;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class RequestServerGlobalsProviderTest
{
    /**
     * @param non-empty-string $url
     * @param array<non-empty-string, string> $expected
     */
    #[DataSet(['https://example.com/path?query=value', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => 'query=value',
        'PATH_INFO' => '/path',
        'REQUEST_URI' => '/path?query=value',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'https',
        'HTTPS' => 'on',
        'SERVER_NAME' => 'example.com',
        'HTTP_HOST' => 'example.com',
        'SERVER_PORT' => '443',
    ]], 'https with query')]
    #[DataSet(['http://example.com/path', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => '',
        'PATH_INFO' => '/path',
        'REQUEST_URI' => '/path',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'http',
        'SERVER_NAME' => 'example.com',
        'HTTP_HOST' => 'example.com',
        'SERVER_PORT' => '80',
    ]], 'http without query')]
    #[DataSet(['http://example.com:8080', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => '',
        'PATH_INFO' => '/',
        'REQUEST_URI' => '/',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'http',
        'SERVER_NAME' => 'example.com',
        'HTTP_HOST' => 'example.com:8080',
        'SERVER_PORT' => '8080',
    ]], 'explicit port and empty path')]
    #[DataSet(['boson://app/index.html?x=1', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => 'x=1',
        'PATH_INFO' => '/index.html',
        'REQUEST_URI' => '/index.html?x=1',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'boson',
        'SERVER_NAME' => 'app',
        'HTTP_HOST' => 'app',
    ]], 'custom scheme has no default port')]
    #[DataSet(['about:blank', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => '',
        'PATH_INFO' => '/blank',
        'REQUEST_URI' => '/blank',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'about',
    ]], 'url without authority')]
    #[DataSet(['wss://example.com/socket', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => '',
        'PATH_INFO' => '/socket',
        'REQUEST_URI' => '/socket',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'wss',
        'HTTPS' => 'on',
        'SERVER_NAME' => 'example.com',
        'HTTP_HOST' => 'example.com',
        'SERVER_PORT' => '443',
    ]], 'secure websocket')]
    #[DataSet(['ws://example.com/socket', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => '',
        'PATH_INFO' => '/socket',
        'REQUEST_URI' => '/socket',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'ws',
        'SERVER_NAME' => 'example.com',
        'HTTP_HOST' => 'example.com',
        'SERVER_PORT' => '80',
    ]], 'websocket')]
    #[DataSet(['http://example.com/a%20b/', [
        'REQUEST_METHOD' => 'GET',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'QUERY_STRING' => '',
        'PATH_INFO' => '/a b/',
        'REQUEST_URI' => '/a%20b/',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_SCHEME' => 'http',
        'SERVER_NAME' => 'example.com',
        'HTTP_HOST' => 'example.com',
        'SERVER_PORT' => '80',
    ]], 'encoded path with trailing slash')]
    public function testRequestInfo(string $url, array $expected): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(url: $url));

        unset($globals['REQUEST_TIME'], $globals['REQUEST_TIME_FLOAT']);

        Assert::same($globals, $expected);
    }

    /**
     * The scheme is provided even in case of the URL has no host.
     */
    public function testSecureUrlWithoutAuthority(): void
    {
        $url = new Url(Scheme::Https, path: new Path(['path'], true));

        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(url: $url));

        Assert::same($globals['REQUEST_SCHEME'], 'https');
        Assert::same($globals['HTTPS'], 'on');
        Assert::array($globals)
            ->doesNotHaveKeys('SERVER_NAME', 'SERVER_PORT', 'HTTP_HOST');
    }

    /**
     * A decoded segment with a path separator would turn into several
     * segments, so such path cannot be provided without the loss
     * of information.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3875#section-4.1.5
     *
     * @param non-empty-string $url
     * @param non-empty-string $target
     */
    #[DataSet(['boson://app/..%2F..%2Fsecret.txt', '/..%2F..%2Fsecret.txt'], 'encoded slash')]
    #[DataSet(['boson://app/..%5C..%5Csecret.txt', '/..%5C..%5Csecret.txt'], 'encoded backslash')]
    #[DataSet(['http://example.com/a%00b', '/a%00b'], 'encoded null byte')]
    public function testPathInfoWithUnsafeSegmentIsNotProvided(string $url, string $target): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(url: $url));

        Assert::array($globals)->doesNotHaveKeys('PATH_INFO');
        Assert::same($globals['REQUEST_URI'], $target);
    }

    /**
     * @param non-empty-string $segment
     */
    #[DataSet(['.'], 'current directory')]
    #[DataSet(['..'], 'parent directory')]
    public function testPathInfoWithDotSegmentIsNotProvided(string $segment): void
    {
        $url = new Url(Scheme::Http, path: new Path([$segment, 'secret.txt'], true));

        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(url: $url));

        Assert::array($globals)->doesNotHaveKeys('PATH_INFO');
    }

    public function testRequestMethod(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(method: 'post'));

        Assert::same($globals['REQUEST_METHOD'], 'POST');
    }

    public function testRequestHeaders(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(headers: [
                'User-Agent' => 'Test Browser',
                'x-custom-header' => 'custom value',
            ]));

        Assert::same($globals['HTTP_USER_AGENT'], 'Test Browser');
        Assert::same($globals['HTTP_X_CUSTOM_HEADER'], 'custom value');
    }

    /**
     * PHP casts an integer-like header name to an integer array key.
     */
    public function testNumericHeaderName(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(headers: ['123' => 'value']));

        Assert::same($globals['HTTP_123'], 'value');
    }

    /**
     * A header with an underscore is indistinguishable from the one with
     * a hyphen, so it could replace a trusted header.
     */
    public function testHeaderWithUnderscoreIsIgnored(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(headers: [
                'X-Forwarded-For' => '10.0.0.1',
                'X_Forwarded_For' => '6.6.6.6',
            ]));

        Assert::same($globals['HTTP_X_FORWARDED_FOR'], '10.0.0.1');
    }

    /**
     * The "HTTP_PROXY" is read as the proxy configuration by HTTP clients.
     *
     * @link https://httpoxy.org/
     */
    public function testProxyHeaderIsIgnored(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(headers: [
                'Proxy' => 'http://evil.example.com',
                'Proxy-Authorization' => 'Basic dGVzdA==',
            ]));

        Assert::array($globals)->doesNotHaveKeys('HTTP_PROXY');
        Assert::same($globals['HTTP_PROXY_AUTHORIZATION'], 'Basic dGVzdA==');
    }

    /**
     * The values of a repeated header are combined into a single one.
     */
    public function testRepeatedHeaderIsCombined(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(headers: [
                'Accept' => ['text/html', 'application/json'],
                'Cookie' => ['a=1', 'b=2'],
            ]));

        Assert::same($globals['HTTP_ACCEPT'], 'text/html, application/json');
        Assert::same($globals['HTTP_COOKIE'], 'a=1; b=2');
    }

    /**
     * The content headers are meta-variables of the CGI,
     * so they are available without the prefix too.
     */
    public function testContentHeadersAreMetaVariables(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(headers: [
                'Content-Type' => 'application/json',
                'Content-Length' => '42',
            ]));

        Assert::same($globals['CONTENT_TYPE'], 'application/json');
        Assert::same($globals['CONTENT_LENGTH'], '42');
        Assert::same($globals['HTTP_CONTENT_TYPE'], 'application/json');
        Assert::same($globals['HTTP_CONTENT_LENGTH'], '42');
    }

    /**
     * The conflicting values of a header that allows only one value
     * are not combined into a list.
     */
    public function testConflictingSingleValueHeaderIsIgnored(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(
                url: 'http://example.com/path',
                headers: [
                    'Host' => ['a.example.com', 'b.example.com'],
                    'Content-Length' => ['1', '2'],
                    'Content-Type' => ['text/html', 'text/plain'],
                    'Accept' => 'text/html',
                ],
            ));

        Assert::same($globals['HTTP_HOST'], 'example.com');
        Assert::same($globals['HTTP_ACCEPT'], 'text/html');
        Assert::array($globals)->doesNotHaveKeys(
            'CONTENT_LENGTH',
            'HTTP_CONTENT_LENGTH',
            'CONTENT_TYPE',
            'HTTP_CONTENT_TYPE',
        );
    }

    public function testRepeatedSingleValueHeaderIsProvidedOnce(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(headers: [
                'Content-Length' => ['42', '42'],
            ]));

        Assert::same($globals['CONTENT_LENGTH'], '42');
        Assert::same($globals['HTTP_CONTENT_LENGTH'], '42');
    }

    public function testHostHeaderOverridesUrlHost(): void
    {
        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request(
                url: 'https://example.com:8443/path',
                headers: ['Host' => 'proxy.example.com'],
            ));

        Assert::same($globals['HTTP_HOST'], 'proxy.example.com');
        Assert::same($globals['SERVER_NAME'], 'example.com');
        Assert::same($globals['SERVER_PORT'], '8443');
    }

    public function testRequestTimeFromSystem(): void
    {
        $before = \microtime(true);

        $globals = new RequestServerGlobalsProvider()
            ->getServerGlobals(new Request());

        Assert::true($globals['REQUEST_TIME_FLOAT'] >= $before);
        Assert::true($globals['REQUEST_TIME_FLOAT'] <= \microtime(true));
        Assert::same($globals['REQUEST_TIME'], (int) $globals['REQUEST_TIME_FLOAT']);
    }

    public function testRequestTimeFromClock(): void
    {
        $clock = new FrozenClock(new \DateTimeImmutable('2024-01-01 12:00:00.250000 UTC'));

        $globals = new RequestServerGlobalsProvider($clock)
            ->getServerGlobals(new Request());

        Assert::same($globals['REQUEST_TIME'], 1704110400);
        Assert::same($globals['REQUEST_TIME_FLOAT'], 1704110400.25);
    }
}
