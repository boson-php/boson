<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests;

use Boson\Component\GlobalsProvider\StaticServerGlobalsProvider;
use Boson\Component\Http\Request;
use Boson\Contracts\Http\RequestInterface;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class StaticServerGlobalsProviderTest
{
    private RequestInterface $request;

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->request = new Request();
    }

    public function testCreateWithDefaultServer(): void
    {
        $provider = new StaticServerGlobalsProvider();

        $globals = $provider->getServerGlobals($this->request);

        Assert::array($globals)->hasKeys(
            'DOCUMENT_ROOT',
            'SERVER_NAME',
            'SERVER_PORT',
            'SERVER_SOFTWARE',
        );
        Assert::same($globals['SERVER_SOFTWARE'], 'Boson Runtime');
    }

    public function testCreateWithCustomServer(): void
    {
        $customServer = [
            'DOCUMENT_ROOT' => '/custom/root',
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '8080',
            'SERVER_SOFTWARE' => 'Custom Server',
            'CUSTOM_KEY' => 'custom_value',
        ];

        $provider = new StaticServerGlobalsProvider($customServer);

        $globals = $provider->getServerGlobals($this->request);

        Assert::same($globals['DOCUMENT_ROOT'], '/custom/root');
        Assert::same($globals['SERVER_NAME'], 'example.com');
        Assert::same($globals['SERVER_PORT'], '8080');
        Assert::same($globals['SERVER_SOFTWARE'], 'Custom Server');
        Assert::same($globals['CUSTOM_KEY'], 'custom_value');
    }

    public function testFilterNonScalarValues(): void
    {
        $server = [
            'ARRAY_VALUE' => ['not', 'scalar'],
            'OBJECT_VALUE' => new \stdClass(),
            'NULL_VALUE' => null,
            'STRING_VALUE' => 'valid',
            'INT_VALUE' => 42,
            'BOOL_VALUE' => true,
        ];

        $provider = new StaticServerGlobalsProvider($server);

        $globals = $provider->getServerGlobals($this->request);

        Assert::array($globals)->doesNotHaveKeys('ARRAY_VALUE', 'OBJECT_VALUE', 'NULL_VALUE');
        Assert::same($globals['STRING_VALUE'], 'valid');
        Assert::same($globals['INT_VALUE'], 42);
        Assert::same($globals['BOOL_VALUE'], true);
    }

    public function testFilterEmptyKeys(): void
    {
        $server = [
            '' => 'empty key',
            'VALID_KEY' => 'valid value',
        ];

        $provider = new StaticServerGlobalsProvider($server);

        $globals = $provider->getServerGlobals($this->request);

        Assert::array($globals)->doesNotHaveKeys('');
        Assert::same($globals['VALID_KEY'], 'valid value');
    }

    public function testDocumentRootFromScriptFilename(): void
    {
        $server = [
            'SCRIPT_FILENAME' => '/var/www/script.php',
        ];

        $provider = new StaticServerGlobalsProvider($server);

        $globals = $provider->getServerGlobals($this->request);

        Assert::same($globals['DOCUMENT_ROOT'], '/var/www');
    }

    public function testDocumentRootFromCurrentDirectory(): void
    {
        $server = [];

        $provider = new StaticServerGlobalsProvider($server);

        $globals = $provider->getServerGlobals($this->request);

        Assert::same($globals['DOCUMENT_ROOT'], (string) \getcwd());
    }

    public function testDefaultServerValues(): void
    {
        $server = [];

        $provider = new StaticServerGlobalsProvider($server);

        $globals = $provider->getServerGlobals($this->request);

        Assert::same($globals['SERVER_NAME'], '0.0.0.0');
        Assert::same($globals['SERVER_PORT'], '0');
        Assert::same($globals['SERVER_SOFTWARE'], 'Boson Runtime');
    }
}
