<?php

declare(strict_types=1);

namespace Boson\Component\Http\Static\Tests\Mime;

use Boson\Component\Http\Static\Mime\ExtensionMimeTypeDetector;
use Boson\Component\Http\Static\Tests\Stub\RecordingMimeTypeDetector;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ExtensionMimeTypeDetectorTest
{
    public function testDetectCommonMimeTypes(): void
    {
        $detector = new ExtensionMimeTypeDetector();

        Assert::same($detector->findMimeTypeByFile('index.html'), 'text/html');
        Assert::same($detector->findMimeTypeByFile('styles.css'), 'text/css');
        Assert::same($detector->findMimeTypeByFile('script.js'), 'application/javascript');
        Assert::same($detector->findMimeTypeByFile('photo.jpg'), 'image/jpeg');
        Assert::same($detector->findMimeTypeByFile('image.png'), 'image/png');
        Assert::same($detector->findMimeTypeByFile('document.pdf'), 'application/pdf');
    }

    public function testDetectMimeTypeWithMultipleDots(): void
    {
        $detector = new ExtensionMimeTypeDetector();

        Assert::same($detector->findMimeTypeByFile('index.min.html'), 'text/html');
        Assert::same($detector->findMimeTypeByFile('script.min.js'), 'application/javascript');
    }

    public function testDetectMimeTypeWithUppercaseExtension(): void
    {
        $detector = new ExtensionMimeTypeDetector();

        Assert::same($detector->findMimeTypeByFile('index.HTML'), 'text/html');
        Assert::same($detector->findMimeTypeByFile('styles.CSS'), 'text/css');
        Assert::same($detector->findMimeTypeByFile('script.JS'), 'application/javascript');
    }

    public function testDetectMimeTypeWithNoExtension(): void
    {
        $detector = new ExtensionMimeTypeDetector();

        Assert::null($detector->findMimeTypeByFile('file'));
        Assert::null($detector->findMimeTypeByFile('file.'));
    }

    public function testDetectMimeTypeWithUnknownExtension(): void
    {
        $detector = new ExtensionMimeTypeDetector();

        Assert::null($detector->findMimeTypeByFile('file.vasya'));
    }

    public function testDelegateIsCalledWhenNoMimeTypeFound(): void
    {
        $delegate = new RecordingMimeTypeDetector('application/vasya');

        $detector = new ExtensionMimeTypeDetector($delegate);

        Assert::same($detector->findMimeTypeByFile('file.vasya'), 'application/vasya');
        Assert::same($delegate->pathnames, ['file.vasya']);
    }

    public function testDelegateIsNotCalledWhenMimeTypeFound(): void
    {
        $delegate = new RecordingMimeTypeDetector();

        $detector = new ExtensionMimeTypeDetector($delegate);

        Assert::same($detector->findMimeTypeByFile('index.html'), 'text/html');
        Assert::same($delegate->pathnames, []);
    }

    public function testDetectMimeTypeWithPath(): void
    {
        $detector = new ExtensionMimeTypeDetector();

        Assert::same($detector->findMimeTypeByFile('/path/to/file.html'), 'text/html');
        Assert::same($detector->findMimeTypeByFile('\\path\\to\\file.css'), 'text/css');
        Assert::same($detector->findMimeTypeByFile('./path/to/file.js'), 'application/javascript');
    }

    public function testDetectMimeTypeWithSpecialExtensions(): void
    {
        $detector = new ExtensionMimeTypeDetector();

        Assert::same($detector->findMimeTypeByFile('archive.7z'), 'application/x-7z-compressed');
        Assert::same($detector->findMimeTypeByFile('archive.bz2'), 'application/x-bzip2');
        Assert::same($detector->findMimeTypeByFile('archive.gz'), 'application/gzip');
        Assert::same($detector->findMimeTypeByFile('archive.rar'), 'application/vnd.rar');
        Assert::same($detector->findMimeTypeByFile('archive.tar'), 'application/x-tar');
        Assert::same($detector->findMimeTypeByFile('archive.zip'), 'application/zip');
    }
}
