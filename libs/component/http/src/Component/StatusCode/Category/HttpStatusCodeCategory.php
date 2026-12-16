<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode\Category;

use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;

final readonly class HttpStatusCodeCategory implements StatusCodeCategoryInterface
{
    use StatusCodeCategoryImpl;

    /**
     * @internal this is an internal library constructor, please do not use it in your code
     * @psalm-internal Boson\Component\Http\Component
     */
    public function __construct(string $name, ?bool $isError)
    {
        self::assertValidName($name);

        $this->name = $name;
        $this->isError = $isError;
    }
}
