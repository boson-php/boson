<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;

final class EnvProcessor implements EnvVarProcessorInterface
{
    public function getEnv(string $prefix, string $name, \Closure $getEnv): string
    {
        return $prefix . '-' . $name;
    }

    public static function getProvidedTypes(): array
    {
        return ['stub' => 'string'];
    }
}
