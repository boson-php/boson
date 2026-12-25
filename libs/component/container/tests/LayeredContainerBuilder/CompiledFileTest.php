<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\LayeredContainerBuilder;

use Boson\Component\Container\LayeredContainerBuilder;
use Boson\Component\Container\LayeredContainerBuilder\CompiledFile;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Composer\Autoload\ClassLoader;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(CompiledFile::class)]
final class CompiledFileTest
{
    private const string CONFIG = <<<'YAML'
        layer@window:
            services:
                service: { class: ArrayObject, public: true }
        YAML;

    public function testStoredFileIsUsedSeveralTimes(): void
    {
        $config = new TestingConfig(['services.yaml' => self::CONFIG]);
        $builder = $this->createBuilder($config);

        $first = $builder->build($config->directory . '/var');
        $second = $builder->build($config->directory . '/var/../var');

        Assert::notSame($first->root, $second->root);
        Assert::same($second->create('window')->get('service')::class, \ArrayObject::class);
    }

    public function testLoadedFileIsRewrittenByAnotherProcess(): void
    {
        $config = new TestingConfig(['services.yaml' => self::CONFIG]);
        $builder = $this->createBuilder($config);

        $builder->build($config->directory . '/var');
        \file_put_contents($config->directory . '/var/container.php', '<?php return null;');
        $factory = $builder->build($config->directory . '/var');

        Assert::same($factory->create('window')->get('service')::class, \ArrayObject::class);
    }

    public function testStoredFileIsReadFromArchive(): void
    {
        $config = new TestingConfig(['services.yaml' => self::CONFIG]);
        $this->createBuilder($config)
            ->build($config->directory . '/var');

        $archive = $config->directory . '/application.tar';
        new \PharData($archive)->addFile($config->directory . '/var/container.php', 'var/container.php');

        $result = $this->buildInNewProcess('phar://' . $archive . '/var');

        Assert::same($result['service'], \ArrayObject::class);
        Assert::string(\implode("\n", $result['files']))
            ->contains('application.tar/var/container.php');
    }

    public function testStoredFileDoesNotRequireCompiler(): void
    {
        $config = new TestingConfig(['services.yaml' => self::CONFIG]);
        $this->createBuilder($config)
            ->build($config->directory . '/var');

        $result = $this->buildInNewProcess($config->directory . '/var');

        Assert::same($result['service'], \ArrayObject::class);
        Assert::string(\implode("\n", $result['files']))
            ->contains('/dependency-injection/Container.php')
            ->notContains('/dependency-injection/ContainerBuilder.php')
            ->notContains('/symfony/config/')
            ->notContains('/symfony/filesystem/')
            ->notContains('/symfony/yaml/')
            ->notContains('/ContainerCompiler.php');
    }

    private function createBuilder(TestingConfig $config): LayeredContainerBuilder
    {
        return new LayeredContainerBuilder([$config->directory . '/services.yaml'])
            ->withAddedLayer('window');
    }

    /**
     * Classes loaded by other tests do not affect the new process.
     *
     * @param non-empty-string $directory
     *
     * @return array{service: class-string, files: list<non-empty-string>}
     */
    private function buildInNewProcess(string $directory): array
    {
        $autoload = \dirname(new \ReflectionClass(ClassLoader::class)->getFileName(), 2) . '/autoload.php';

        $process = \proc_open(
            command: [\PHP_BINARY, \dirname(__DIR__) . '/Fixture/build.php', $autoload, $directory],
            descriptor_spec: [1 => ['pipe', 'w']],
            pipes: $pipes,
        );

        $output = \stream_get_contents($pipes[1]);

        \fclose($pipes[1]);
        \proc_close($process);

        return \json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
    }
}
