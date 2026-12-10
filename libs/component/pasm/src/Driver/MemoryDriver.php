<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver;

use Boson\Component\Pasm\Driver\Memory\ExecutableMemoryInterface;
use Boson\Component\Pasm\Exception\InternalErrorException;
use Boson\Component\WeakType\ObservableWeakMap;
use FFI\CData;

/**
 * Driver which places the code into the executable memory
 * of the platform and returns the pointer to it.
 */
abstract class MemoryDriver implements DriverInterface
{
    /**
     * Compiled functions of all drivers and their memory, released
     * along with the function.
     *
     * The map is shared by the process: the function returned to the
     * caller must stay callable after the driver (and its executor) is
     * destroyed, so the memory must not be bound to the driver lifetime.
     *
     * @var ObservableWeakMap<CData, CData>|null
     */
    private static ?ObservableWeakMap $functions = null;

    abstract public bool $isSupported {
        get;
    }

    public function __construct(
        private readonly ExecutableMemoryInterface $memory,
    ) {}

    public function compile(string $signature, string $code): callable
    {
        $length = \strlen($code);

        $memory = $this->memory->allocate($length);

        try {
            \FFI::memcpy($memory, $code, $length);

            $this->memory->protect($memory, $length);

            $function = $this->memory->cast($signature, $memory);
        } catch (\Throwable $e) {
            self::release($this->memory, $memory, $length);

            throw $e;
        }

        // The release must not refer to the driver,
        // which may be destroyed before the function
        $allocator = $this->memory;

        self::$functions ??= new ObservableWeakMap();

        return self::$functions->watch(
            key: $function,
            value: $memory,
            onRelease: static function (CData $memory) use ($allocator, $length): void {
                self::release($allocator, $memory, $length);
            },
        );
    }

    /**
     * Releases the memory, the failure is reported as a warning: the
     * release is called by the GC, so an exception would be thrown at
     * an arbitrary point of the program.
     *
     * @param int<0, max> $length
     */
    private static function release(ExecutableMemoryInterface $allocator, CData $memory, int $length): void
    {
        try {
            $allocator->release($memory, $length);
        } catch (InternalErrorException $e) {
            \trigger_error($e->getMessage() . ', the memory of the compiled code is leaked', \E_USER_WARNING);
        }
    }
}
