<?php

declare(strict_types=1);

namespace Boson\Tests\Unit\Application;

use Boson\ApplicationCreateInfo;
use Boson\Tests\Stub\TestingApplicationStub;

abstract class ApplicationTestCase
{
    protected function createApplication(ApplicationCreateInfo $info = new ApplicationCreateInfo()): TestingApplicationStub
    {
        return new TestingApplicationStub($info);
    }
}
