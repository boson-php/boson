<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\DependencyInjection\Attribute\WhenNot;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

/**
 * The function returned by the PHP configuration file.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ConfigFunction
{
    /**
     * The parameter that receives the name of the context.
     */
    public const string CONTEXT_PARAMETER = 'string $context';

    /**
     * The parameter that receives the name of the environment.
     */
    public const string ENVIRONMENT_PARAMETER = 'string $env';

    /**
     * Gets {@see true} in case of the function describes several contexts.
     */
    public bool $isContextAware {
        get => \in_array(self::CONTEXT_PARAMETER, $this->signatures, true);
    }

    /**
     * The signatures of all parameters, like "string $context".
     *
     * @var list<string>
     */
    private array $signatures {
        get {
            $signatures = [];

            foreach ($this->function->getParameters() as $parameter) {
                $signatures[] = $this->getSignature($parameter);
            }

            return $signatures;
        }
    }

    private readonly \ReflectionFunction $function;

    public function __construct(
        callable $function,
        private readonly string $file,
    ) {
        $this->function = new \ReflectionFunction($function(...));
    }

    /**
     * Returns {@see true} in case of the function is allowed in the environment.
     */
    public function isEnabled(?string $environment): bool
    {
        $allowed = $this->getEnvironments(When::class);

        if ($allowed !== []) {
            return \in_array($environment, $allowed, true);
        }

        return !\in_array($environment, $this->getEnvironments(WhenNot::class), true);
    }

    /**
     * @param array<non-empty-string, mixed> $arguments the values, indexed by the type
     *        of the parameter or by the type together with the name
     *
     * @throws InvalidArgumentException in case of the value of the parameter is not defined
     */
    public function call(array $arguments): void
    {
        $resolved = [];

        foreach ($this->function->getParameters() as $parameter) {
            $resolved[] = $this->resolveArgument($parameter, $arguments);
        }

        $this->function->invokeArgs($resolved);
    }

    /**
     * Returns the names of environments listed in the attributes of the function.
     *
     * @param class-string<When|WhenNot> $attribute
     *
     * @return list<string>
     */
    private function getEnvironments(string $attribute): array
    {
        $environments = [];

        foreach ($this->function->getAttributes($attribute, \ReflectionAttribute::IS_INSTANCEOF) as $reflection) {
            $environments[] = $reflection->newInstance()->env;
        }

        return $environments;
    }

    /**
     * @param array<non-empty-string, mixed> $arguments
     */
    private function resolveArgument(\ReflectionParameter $parameter, array $arguments): mixed
    {
        return $arguments[$this->getType($parameter)]
            ?? $arguments[$this->getSignature($parameter)]
            ?? throw new InvalidArgumentException(\sprintf(
                'Could not resolve argument "%s" for "%s"',
                $this->getSignature($parameter),
                $this->file,
            ));
    }

    private function getSignature(\ReflectionParameter $parameter): string
    {
        return \ltrim($this->getType($parameter) . ' $' . $parameter->name);
    }

    private function getType(\ReflectionParameter $parameter): string
    {
        return \ltrim((string) $parameter->getType(), '?');
    }
}
