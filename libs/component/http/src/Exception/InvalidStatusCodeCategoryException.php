<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

final class InvalidStatusCodeCategoryException extends InvalidComponentArgumentException
{
    public static function becauseCategoryNameIsEmpty(): self
    {
        return new self('Status code category name cannot be empty');
    }
}
