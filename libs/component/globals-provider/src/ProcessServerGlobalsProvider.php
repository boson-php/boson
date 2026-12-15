<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider;

use Boson\Contracts\Http\RequestInterface;

/**
 * Provides the values of the current process, which
 * do not depend on a request.
 *
 * The result contains the scalar values of the string keys only, the
 * "DOCUMENT_ROOT" and the "SERVER_SOFTWARE" are always defined.
 *
 * ```
 * $server = new ProcessServerGlobalsProvider(['SCRIPT_FILENAME' => '/app/index.php'])
 *     ->getServerGlobals($request);
 *
 * echo $server['DOCUMENT_ROOT']; // "/app"
 * ```
 */
final readonly class ProcessServerGlobalsProvider implements ServerGlobalsProviderInterface
{
    /**
     * The values provided for any request.
     *
     * @var array<non-empty-string, scalar>
     */
    private array $server;

    /**
     * @param array<array-key, mixed>|null $default the source values,
     *        the `$_SERVER` of the process by default
     */
    public function __construct(?array $default = null)
    {
        $this->server = $this->extendServerGlobalParams(
            server: $this->filterServerGlobalParams($default ?? $_SERVER),
        );
    }

    /**
     * @param array<non-empty-string, scalar> $server
     *
     * @return array<non-empty-string, scalar>
     */
    private function extendServerGlobalParams(array $server): array
    {
        $root = $server['DOCUMENT_ROOT'] ?? null;

        if (!\is_string($root) || $root === '') {
            $server['DOCUMENT_ROOT'] = $this->getDocumentRoot($server);
        }

        $server['SERVER_SOFTWARE'] ??= 'Boson Runtime';

        return $server;
    }

    /**
     * @param array<non-empty-string, scalar> $server
     */
    private function getDocumentRoot(array $server): string
    {
        $script = $server['SCRIPT_FILENAME'] ?? null;

        if (!\is_string($script)) {
            return (string) \getcwd();
        }

        $directory = \dirname($script);

        // The script without a directory (like the "app.php" of the
        // "php app.php" command) is located in the working one
        if ($directory === '.' || $directory === '') {
            return (string) \getcwd();
        }

        return $directory;
    }

    /**
     * @param array<array-key, mixed> $server
     *
     * @return array<non-empty-string, scalar>
     */
    private function filterServerGlobalParams(array $server): array
    {
        $result = [];

        foreach ($server as $key => $value) {
            if (\is_string($key) && $key !== '' && \is_scalar($value)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    public function getServerGlobals(RequestInterface $request): array
    {
        return $this->server;
    }
}
