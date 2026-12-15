<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider;

use Boson\Contracts\Http\RequestInterface;

/**
 * Combines the values of several providers, a value
 * of a later provider overrides the one of an earlier.
 *
 * ```
 * $provider = new CompoundServerGlobalsProvider([
 *     new ProcessServerGlobalsProvider(),
 *     new RequestServerGlobalsProvider(),
 * ]);
 * ```
 */
final readonly class CompoundServerGlobalsProvider implements ServerGlobalsProviderInterface
{
    /**
     * The providers in the order of their application.
     *
     * @var list<ServerGlobalsProviderInterface>
     */
    private array $providers;

    /**
     * @param iterable<mixed, ServerGlobalsProviderInterface> $providers
     */
    public function __construct(iterable $providers)
    {
        $this->providers = \iterator_to_array($providers, false);
    }

    public function getServerGlobals(RequestInterface $request): array
    {
        $result = [];

        foreach ($this->providers as $provider) {
            // Unlike the spread operator, it does not renumber the integer
            // keys PHP casts the integer-like names (like the "5") to
            $result = \array_replace($result, $provider->getServerGlobals($request));
        }

        return $result;
    }
}
