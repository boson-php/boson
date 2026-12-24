<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

use Psr\Container\ContainerExceptionInterface;

abstract class ContainerException extends \RuntimeException implements
    ContainerExceptionInterface {}
