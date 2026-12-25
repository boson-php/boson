<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class UnavailableServiceException extends ContainerException
{
    public static function becauseServiceBelongsToLayer(
        string $id,
        string $layer,
        string $owner,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The "%s" layer uses the service "%s" of the "%s" layer, '
            . 'which is available only in that layer and layers nested in it';

        return new self(\sprintf($message, $layer, $id, $owner), previous: $previous);
    }
}
