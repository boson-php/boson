<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests;

use Boson\Component\GlobalsProvider\ProcessServerGlobalsProvider;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class ProcessServerGlobalsProviderTest
{
    public function testCreateWithDefaultServer(): void
    {
        $provider = new ProcessServerGlobalsProvider();

        $globals = $provider->getServerGlobals(new Request());

        Assert::array($globals)
            ->hasKeys('DOCUMENT_ROOT', 'SERVER_SOFTWARE');
    }

    public function testCreateWithCustomServer(): void
    {
        $server = [
            'DOCUMENT_ROOT' => '/custom/root',
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '8080',
            'SERVER_SOFTWARE' => 'Custom Server',
            'CUSTOM_KEY' => 'custom_value',
        ];

        $provider = new ProcessServerGlobalsProvider($server);

        Assert::same($provider->getServerGlobals(new Request()), $server);
    }

    public function testFilterNonScalarValues(): void
    {
        $provider = new ProcessServerGlobalsProvider([
            'ARRAY_VALUE' => ['not', 'scalar'],
            'OBJECT_VALUE' => new \stdClass(),
            'NULL_VALUE' => null,
            'STRING_VALUE' => 'valid',
            'INT_VALUE' => 42,
            'BOOL_VALUE' => true,
        ]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::array($globals)
            ->doesNotHaveKeys('ARRAY_VALUE', 'OBJECT_VALUE', 'NULL_VALUE');
        Assert::same($globals['STRING_VALUE'], 'valid');
        Assert::same($globals['INT_VALUE'], 42);
        Assert::same($globals['BOOL_VALUE'], true);
    }

    public function testFilterInvalidKeys(): void
    {
        $provider = new ProcessServerGlobalsProvider([
            '' => 'empty key',
            42 => 'integer key',
            'VALID_KEY' => 'valid value',
        ]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::array($globals)->doesNotHaveKeys('', 42);
        Assert::same($globals['VALID_KEY'], 'valid value');
    }

    public function testDocumentRootFromScriptFilename(): void
    {
        $provider = new ProcessServerGlobalsProvider([
            'SCRIPT_FILENAME' => __FILE__,
        ]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['DOCUMENT_ROOT'], __DIR__);
    }

    /**
     * The script of the `php app.php` command has no directory.
     */
    #[DataSet(['app.php'], 'file name only')]
    #[DataSet([''], 'empty')]
    public function testDocumentRootFromRelativeScriptFilename(string $script): void
    {
        $provider = new ProcessServerGlobalsProvider([
            'SCRIPT_FILENAME' => $script,
        ]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['DOCUMENT_ROOT'], (string) \getcwd());
    }

    /**
     * The document root is the prefix of the script path, so the
     * directory is not canonicalized.
     */
    public function testDocumentRootKeepsScriptDirectoryAsIs(): void
    {
        $script = \str_replace('\\', '/', __FILE__);

        $provider = new ProcessServerGlobalsProvider([
            'SCRIPT_FILENAME' => $script,
        ]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['DOCUMENT_ROOT'], \str_replace('\\', '/', __DIR__));
    }

    /**
     * @param array<non-empty-string, mixed> $server
     */
    #[DataSet([['DOCUMENT_ROOT' => false]], 'boolean')]
    #[DataSet([['DOCUMENT_ROOT' => 42]], 'integer')]
    public function testNonStringDocumentRootIsReplaced(array $server): void
    {
        $provider = new ProcessServerGlobalsProvider($server);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['DOCUMENT_ROOT'], (string) \getcwd());
    }

    public function testDocumentRootFromMissingScriptDirectory(): void
    {
        $provider = new ProcessServerGlobalsProvider([
            'SCRIPT_FILENAME' => '/missing-boson-directory/script.php',
        ]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['DOCUMENT_ROOT'], '/missing-boson-directory');
    }

    public function testEmptyDocumentRootIsReplaced(): void
    {
        $provider = new ProcessServerGlobalsProvider([
            'DOCUMENT_ROOT' => '',
            'SCRIPT_FILENAME' => __FILE__,
        ]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['DOCUMENT_ROOT'], __DIR__);
    }

    public function testDocumentRootFromCurrentDirectory(): void
    {
        $provider = new ProcessServerGlobalsProvider([]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['DOCUMENT_ROOT'], (string) \getcwd());
    }

    /**
     * The host and the port of the server are known from
     * a request only, so they have no default values.
     */
    public function testDefaultServerValues(): void
    {
        $provider = new ProcessServerGlobalsProvider([]);

        Assert::same($provider->getServerGlobals(new Request()), [
            'DOCUMENT_ROOT' => (string) \getcwd(),
            'SERVER_SOFTWARE' => 'Boson Runtime',
        ]);
    }
}
