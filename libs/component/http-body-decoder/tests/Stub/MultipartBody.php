<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests\Stub;

use Boson\Component\Http\Request;

final class MultipartBody
{
    public const string CONTENT_TYPE = 'multipart/form-data; boundary=B';

    public const string CLOSE = "--B--\r\n";

    public static function field(string $name, string $value): string
    {
        return self::part('Content-Disposition: form-data; name="' . $name . '"', $value);
    }

    public static function part(string $headers, string $content): string
    {
        return "--B\r\n" . $headers . "\r\n\r\n" . $content . "\r\n";
    }

    /**
     * @param string|iterable<mixed, string> $body
     */
    public static function request(string|iterable $body, string $contentType = self::CONTENT_TYPE): Request
    {
        return new Request(headers: ['content-type' => $contentType], body: $body);
    }
}
