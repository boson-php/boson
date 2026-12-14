<?php

namespace PHPSTORM_META {

    registerArgumentsSet('boson_http_header_name',
        'accept',
        'accept-ch',
        'accept-encoding',
        'accept-language',
        'accept-patch',
        'accept-post',
        'accept-ranges',
        'access-control-allow-credentials',
        'access-control-allow-headers',
        'access-control-allow-methods',
        'access-control-allow-origin',
        'access-control-expose-headers',
        'access-control-max-age',
        'access-control-request-headers',
        'access-control-request-method',
        'age',
        'allow',
        'alt-svc',
        'alt-used',
        'attribution-reporting-eligible',
        'attribution-reporting-register-source',
        'attribution-reporting-register-trigger',
        'authorization',
        'available-dictionary',
        'cache-control',
        'clear-site-data',
        'connection',
        'content-digest',
        'content-disposition',
        'content-dpr',
        'content-encoding',
        'content-language',
        'content-length',
        'content-location',
        'content-range',
        'content-security-policy',
        'content-security-policy-report-only',
        'content-type',
        'cookie',
        'critical-ch',
        'cross-origin-embedder-policy',
        'cross-origin-opener-policy',
        'cross-origin-resource-policy',
        'date',
        'device-memory',
        'dictionary-id',
        'dnt',
        'downlink',
        'dpr',
        'early-data',
        'ect',
        'etag',
        'expect',
        'expect-ct',
        'expires',
        'forwarded',
        'from',
        'host',
        'if-match',
        'if-modified-since',
        'if-none-match',
        'if-range',
        'if-unmodified-since',
        'keep-alive',
        'last-modified',
        'link',
        'location',
        'max-forwards',
        'nel',
        'no-vary-search',
        'observe-browsing-topics',
        'origin',
        'origin-agent-cluster',
        'permissions-policy',
        'pragma',
        'prefer',
        'preference-applied',
        'priority',
        'proxy-authenticate',
        'proxy-authorization',
        'range',
        'referer',
        'referrer-policy',
        'refresh',
        'report-to',
        'reporting-endpoints',
        'repr-digest',
        'retry-after',
        'rtt',
        'save-data',
        'sec-browsing-topics',
        'sec-ch-prefers-color-scheme',
        'sec-ch-prefers-reduced-motion',
        'sec-ch-prefers-reduced-transparency',
        'sec-ch-ua',
        'sec-ch-ua-arch',
        'sec-ch-ua-bitness',
        'sec-ch-ua-form-factors',
        'sec-ch-ua-full-version',
        'sec-ch-ua-full-version-list',
        'sec-ch-ua-mobile',
        'sec-ch-ua-model',
        'sec-ch-ua-platform',
        'sec-ch-ua-platform-version',
        'sec-ch-ua-wow64',
        'sec-fetch-dest',
        'sec-fetch-mode',
        'sec-fetch-site',
        'sec-fetch-user',
        'sec-gpc',
        'sec-purpose',
        'sec-speculation-tags',
        'sec-websocket-accept',
        'sec-websocket-extensions',
        'sec-websocket-key',
        'sec-websocket-protocol',
        'sec-websocket-version',
        'server',
        'server-timing',
        'service-worker',
        'service-worker-allowed',
        'service-worker-navigation-preload',
        'set-cookie',
        'set-login',
        'sourcemap',
        'speculation-rules',
        'strict-transport-security',
        'supports-loading-mode',
        'te',
        'timing-allow-origin',
        'tk',
        'trailer',
        'transfer-encoding',
        'upgrade',
        'upgrade-insecure-requests',
        'use-as-dictionary',
        'user-agent',
        'vary',
        'via',
        'viewport-width',
        'want-content-digest',
        'want-repr-digest',
        'width',
        'www-authenticate',
        'x-content-type-options',
        'x-dns-prefetch-control',
        'x-forwarded-for',
        'x-forwarded-host',
        'x-forwarded-proto',
        'x-frame-options',
        'x-permitted-cross-domain-policies',
        'x-powered-by',
        'x-robots-tag',
        'x-xss-protection'
    );

    registerArgumentsSet('boson_http_method',
        'GET',
        'HEAD',
        'OPTIONS',
        'TRACE',
        'PUT',
        'DELETE',
        'POST',
        'PATCH',
        'CONNECT',
        'QUERY'
    );

    registerArgumentsSet('boson_http_status_code',
        100, 101, 102, 103,
        200, 201, 202, 203, 204, 205, 206, 207, 208, 226,
        300, 301, 302, 303, 304, 305, 306, 307, 308,
        400, 401, 402, 403, 404, 405, 406, 407, 408, 409,
        410, 411, 412, 413, 414, 415, 416, 417, 418,
        421, 422, 423, 424, 425, 426, 428, 429,
        431, 444, 451, 499,
        500, 501, 502, 503, 504, 505, 506, 507, 508,
        510, 511, 599
    );

    registerArgumentsSet('boson_http_json_encoding_flags', JSON_HEX_QUOT
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_NUMERIC_CHECK
        | JSON_PRETTY_PRINT
        | JSON_UNESCAPED_SLASHES
        | JSON_FORCE_OBJECT
        | JSON_PRESERVE_ZERO_FRACTION
        | JSON_UNESCAPED_UNICODE
        | JSON_PARTIAL_OUTPUT_ON_ERROR
        | JSON_UNESCAPED_LINE_TERMINATORS
        | JSON_THROW_ON_ERROR
    );

    expectedArguments(\Boson\Contracts\Http\Component\HeadersInterface::first(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Contracts\Http\Component\HeadersInterface::all(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Contracts\Http\Component\HeadersInterface::has(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Contracts\Http\Component\HeadersInterface::contains(), 0, argumentsSet('boson_http_header_name'));

    expectedArguments(\Boson\Component\Http\Component\HeadersMap::first(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Component\HeadersMap::all(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Component\HeadersMap::has(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Component\HeadersMap::contains(), 0, argumentsSet('boson_http_header_name'));

    expectedArguments(\Boson\Component\Http\Component\HeadersMap::withHeader(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Component\HeadersMap::withAddedHeader(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Component\HeadersMap::withoutHeader(), 0, argumentsSet('boson_http_header_name'));

    expectedArguments(\Boson\Component\Http\Request::withHeader(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Request::withAddedHeader(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Request::withoutHeader(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Response::withHeader(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Response::withAddedHeader(), 0, argumentsSet('boson_http_header_name'));
    expectedArguments(\Boson\Component\Http\Response::withoutHeader(), 0, argumentsSet('boson_http_header_name'));

    expectedArguments(\Boson\Component\Http\Request::__construct(), 0, argumentsSet('boson_http_method'));
    expectedArguments(\Boson\Component\Http\Request::withMethod(), 0, argumentsSet('boson_http_method'));

    expectedArguments(\Boson\Component\Http\Response::__construct(), 1, argumentsSet('boson_http_status_code'));
    expectedArguments(\Boson\Component\Http\Response::redirect(), 1, argumentsSet('boson_http_status_code'));
    expectedArguments(\Boson\Component\Http\Response::html(), 1, argumentsSet('boson_http_status_code'));
    expectedArguments(\Boson\Component\Http\Response::text(), 1, argumentsSet('boson_http_status_code'));
    expectedArguments(\Boson\Component\Http\Response::stream(), 1, argumentsSet('boson_http_status_code'));
    expectedArguments(\Boson\Component\Http\Response::json(), 1, argumentsSet('boson_http_status_code'));
    expectedArguments(\Boson\Component\Http\Response::json(), 3, argumentsSet('boson_http_json_encoding_flags'));
    expectedArguments(\Boson\Component\Http\Response::withStatus(), 0, argumentsSet('boson_http_status_code'));
    expectedReturnValues(\Boson\Component\Http\Response::$status, argumentsSet('boson_http_status_code'));
}
