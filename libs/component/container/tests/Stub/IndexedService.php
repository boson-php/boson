<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: 'custom')]
final class IndexedService {}
