<?php

declare(strict_types=1);

namespace Boson\Component\Container\LayeredContainerBuilder;

use Boson\Component\Container\LayeredContainerFactory;
use Symfony\Component\Config\ConfigCache;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The file that stores the code of compiled containers.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class CompiledFile
{
    private const string OPENING_TAG = '<?php';

    /**
     * The results of all files executed by the process, indexed by the real path.
     *
     * The state is shared, because classes declared by the files are shared too.
     *
     * @var array<string, \Closure(): LayeredContainerFactory>
     */
    private static array $factories = [];

    public bool $exists {
        get => \is_file($this->pathname);
    }

    /**
     * The same for all spellings of the path to the existing file.
     */
    private string $realpath {
        get {
            $realpath = \realpath($this->pathname);

            // The file inside of the archive does not have a real path
            if ($realpath === false) {
                return $this->pathname;
            }

            return $realpath;
        }
    }

    public function __construct(
        /**
         * @var non-empty-string
         */
        public readonly string $pathname,
    ) {}

    /**
     * @throws IOException in case of the directory cannot be created
     */
    public function createDirectory(): void
    {
        new Filesystem()->mkdir(\dirname($this->pathname));
    }

    /**
     * @param string $code the code without the opening tag
     *
     * @throws IOException in case of the file cannot be written
     */
    public function write(string $code): void
    {
        new ConfigCache($this->pathname, false)->write(self::OPENING_TAG . $code);

        unset(self::$factories[$this->realpath]);
    }

    public function createFactory(): LayeredContainerFactory
    {
        // The second execution of the same code would declare its classes again
        $create = self::$factories[$this->realpath] ??= $this->execute();

        return $create();
    }

    /**
     * @return \Closure(): LayeredContainerFactory
     */
    private function execute(): \Closure
    {
        // The compiler describes the result of the code
        // @phpstan-ignore return.type
        return require $this->realpath;
    }
}
