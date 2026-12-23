<?php

declare(strict_types=1);

namespace Boson\Tests\Unit\Application;

use Boson\ApplicationCreateInfo;
use Testo\Test;

#[Test]
final class ApplicationConfigurationTest extends ApplicationTestCase
{
    private function isPHPDebugModeEnabled(): bool
    {
        $debug = false;

        assert($debug = true);

        return $debug;
    }

    public function testDebugValueIsEqualToPHPGlobalSettings(): void
    {
        $app = $this->createApplication();

        \Testo\Assert::same($app->isDebug, $this->isPHPDebugModeEnabled());
    }

    public function testEnableDebug(): void
    {
        $app = $this->createApplication(new ApplicationCreateInfo(
            debug: true,
        ));

        $devTools = null;
        $contextMenu = null;

        $app->saucer->onMethodCall('saucer_webview_set_dev_tools', function ($_, bool $enabled) use (&$devTools) {
            $devTools = $enabled;
        });

        $app->saucer->onMethodCall('saucer_webview_set_context_menu', function ($_, bool $enabled) use (&$contextMenu) {
            $contextMenu = $enabled;
        });

        $app->run();

        \Testo\Assert::true($app->isDebug);
        \Testo\Assert::true($devTools);
        \Testo\Assert::true($contextMenu);
    }

    public function testDisableDebug(): void
    {
        $app = $this->createApplication(new ApplicationCreateInfo(
            debug: false,
        ));

        $devTools = null;
        $contextMenu = null;

        $app->saucer->onMethodCall('saucer_webview_set_dev_tools', function ($_, bool $enabled) use (&$devTools) {
            $devTools = $enabled;
        });

        $app->saucer->onMethodCall('saucer_webview_set_context_menu', function ($_, bool $enabled) use (&$contextMenu) {
            $contextMenu = $enabled;
        });

        $app->run();

        \Testo\Assert::false($app->isDebug);
        \Testo\Assert::false($devTools);
        \Testo\Assert::false($contextMenu);
    }
}
