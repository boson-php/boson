<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests\Headers;

use Boson\Component\Http\Component\Headers\ParameterizedHeader;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ParameterizedHeaderTest
{
    public function testValueAndParametersAreProvided(): void
    {
        $header = new ParameterizedHeader('form-data', ['name' => 'Field', 'filename' => 'File.TXT']);

        Assert::same($header->value, 'form-data');
        Assert::same($header->parameters, ['name' => 'Field', 'filename' => 'File.TXT']);
    }

    public function testParametersAreOptional(): void
    {
        Assert::same(new ParameterizedHeader('text/html')->parameters, []);
    }

    public function testValueIsLowerCased(): void
    {
        Assert::same(new ParameterizedHeader('Text/HTML')->value, 'text/html');
    }

    public function testNamesOfParametersAreLowerCased(): void
    {
        $header = new ParameterizedHeader('text/html', ['Charset' => 'UTF-8', 5 => 'five']);

        Assert::same($header->parameters, ['charset' => 'UTF-8', 5 => 'five']);
    }
}
