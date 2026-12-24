<?php

declare(strict_types=1);

namespace Boson\Api\Dialog;

use Boson\Api\Dialog\Event\DirectoriesSelecting;
use Boson\Api\Dialog\Event\DirectorySelected;
use Boson\Api\Dialog\Event\DirectorySelecting;
use Boson\Api\Dialog\Event\FileSelected;
use Boson\Api\Dialog\Event\FileSelecting;
use Boson\Api\Dialog\Event\FilesSelecting;
use Boson\Api\Dialog\Event\UriOpened;
use Boson\Api\Dialog\Event\UriOpening;
use Boson\Api\LoadedApplicationExtension;
use Boson\Internal\BufferedStringReader;
use FFI\CData;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Api\Dialog
 */
final class SaucerDialogApi extends LoadedApplicationExtension implements
    DialogApiInterface
{
    /**
     * The `saucer_desktop*` struct, created on the first use.
     */
    private CData $desktop {
        get => $this->desktop ??= $this->app->saucer->saucer_desktop_new($this->app->id->ptr);
    }

    private function applyDirectory(CData $options, ?string $directory): void
    {
        $directory ??= \getcwd();

        if (\is_string($directory) && $directory !== '') {
            $this->app->saucer->saucer_picker_options_set_initial($options, $directory);
        }
    }

    /**
     * @param iterable<mixed, mixed> $filter
     */
    private function applyFilter(CData $options, iterable $filter): void
    {
        $index = 0;

        // The library expects the "filter1\0filter2\0" format
        $filters = '';

        foreach ($filter as $item) {
            ++$index;

            if (\is_string($item) && $item !== '') {
                $filters .= $item . "\0";
                continue;
            }

            throw new \InvalidArgumentException(\sprintf(
                'Filter #%d element must be a non empty string',
                $index - 1,
            ));
        }

        if ($filters !== '') {
            $this->app->saucer->saucer_picker_options_set_filters($options, $filters, \strlen($filters));
        }
    }

    /**
     * @param list<non-empty-string> $filter
     */
    private function createOptions(?string $directory, array $filter): CData
    {
        $options = $this->app->saucer->saucer_picker_options_new();

        $this->applyDirectory($options, $directory);
        $this->applyFilter($options, $filter);

        return $options;
    }

    /**
     * Shows the dialog and returns its raw result, which is empty
     * in case of the dialog has been cancelled.
     *
     * The dialog is shown by the library while only the size of the
     * result is requested, the result itself is read by the next call.
     *
     * @param list<non-empty-string> $filter
     * @param \Closure(CData, CData, CData|null, CData|null, CData|null): void $picker
     */
    private function pick(?string $directory, array $filter, \Closure $picker): string
    {
        $options = $this->createOptions($directory, $filter);

        try {
            return new BufferedStringReader($this->app->saucer)
                ->read(function (?CData $buffer, CData $size) use ($picker, $options): void {
                    $picker($this->desktop, $options, $buffer, $size, null);
                });
        } finally {
            $this->app->saucer->saucer_picker_options_free($options);
        }
    }

    /**
     * @param list<non-empty-string> $filter
     * @param \Closure(CData, CData, CData|null, CData|null, CData|null): void $picker
     *
     * @return non-empty-string|null
     */
    private function selectOne(?string $directory, array $filter, \Closure $picker): ?string
    {
        $result = $this->pick($directory, $filter, $picker);

        if ($result === '') {
            return null;
        }

        return $result;
    }

    /**
     * @param list<non-empty-string> $filter
     * @param \Closure(CData, CData, CData|null, CData|null, CData|null): void $picker
     *
     * @return list<non-empty-string>
     */
    private function selectMany(?string $directory, array $filter, \Closure $picker): array
    {
        $result = [];

        // The library returns the selected paths as a NUL-delimited list
        foreach (\explode("\0", $this->pick($directory, $filter, $picker)) as $item) {
            if ($item !== '') {
                $result[] = $item;
            }
        }

        return $result;
    }

    public function open(string|\Stringable $uri): void
    {
        if (!$this->intent(new UriOpening($this->app, $uri))) {
            return;
        }

        if (($uri = (string) $uri) === '') {
            throw new \InvalidArgumentException('URI cannot be empty');
        }

        $this->app->saucer->saucer_desktop_open($this->desktop, $uri);

        $this->dispatch(new UriOpened($this->app, $uri));
    }

    public function selectDirectory(?string $directory = null, iterable $filter = []): ?string
    {
        if (!$this->intent(new DirectorySelecting($this->app, $directory, $filter))) {
            return null;
        }

        $filter = \iterator_to_array($filter, false);

        $result = $this->selectOne($directory, $filter, $this->app->saucer->saucer_picker_pick_folder(...));

        if ($result !== null) {
            $this->dispatch(new DirectorySelected($this->app, $result, $directory, $filter));
        }

        return $result;
    }

    public function selectFile(?string $directory = null, iterable $filter = []): ?string
    {
        if (!$this->intent(new FileSelecting($this->app, $directory, $filter))) {
            return null;
        }

        $filter = \iterator_to_array($filter, false);

        $result = $this->selectOne($directory, $filter, $this->app->saucer->saucer_picker_pick_file(...));

        if ($result !== null) {
            $this->dispatch(new FileSelected($this->app, $result, $directory, $filter));
        }

        return $result;
    }

    /**
     * @return list<non-empty-string>
     */
    public function selectFiles(?string $directory = null, iterable $filter = []): array
    {
        if (!$this->intent(new FilesSelecting($this->app, $directory, $filter))) {
            return [];
        }

        $filter = \iterator_to_array($filter, false);

        $result = $this->selectMany($directory, $filter, $this->app->saucer->saucer_picker_pick_files(...));

        foreach ($result as $selection) {
            $this->dispatch(new FileSelected($this->app, $selection, $directory, $filter));
        }

        return $result;
    }

    /**
     * The library is not able to select several directories at once,
     * so the list contains a single directory at most.
     *
     * @return list<non-empty-string>
     */
    public function selectDirectories(?string $directory = null, iterable $filter = []): array
    {
        if (!$this->intent(new DirectoriesSelecting($this->app, $directory, $filter))) {
            return [];
        }

        $filter = \iterator_to_array($filter, false);

        $result = $this->selectMany($directory, $filter, $this->app->saucer->saucer_picker_pick_folder(...));

        foreach ($result as $selection) {
            $this->dispatch(new DirectorySelected($this->app, $selection, $directory, $filter));
        }

        return $result;
    }

    public function __destruct()
    {
        // The property is typed and uninitialized until the first use,
        // so there is nothing to release in case of it has never been read
        if (new \ReflectionProperty($this, 'desktop')->isInitialized($this)) {
            $this->app->saucer->saucer_desktop_free($this->desktop);
        }
    }
}
