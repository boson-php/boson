<?php

declare(strict_types=1);

namespace Boson\Component\EventListener\Tests\Stub;

use Boson\Contracts\EventListener\Event;

/**
 * @template-extends Event<object>
 */
final class ExampleEvent extends Event
{
    public function __construct()
    {
        parent::__construct(new \stdClass());
    }
}
