<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Tests;

use Composer\InstalledVersions;
use Enabel\CodingStandard\Application;
use PHPUnit\Framework\TestCase;

final class ApplicationTest extends TestCase
{
    public function testVersionComesFromInstalledPackage(): void
    {
        $application = new Application();

        self::assertSame(
            InstalledVersions::getPrettyVersion(Application::PACKAGE_NAME),
            $application->getVersion(),
        );
        self::assertNotSame(Application::UNKNOWN_VERSION, $application->getVersion());
    }

    public function testVersionFallsBackWhenPackageIsNotInstalled(): void
    {
        self::assertSame(Application::UNKNOWN_VERSION, Application::resolveVersion('enabel/not-installed'));
    }

    public function testNameIsSet(): void
    {
        self::assertSame(Application::NAME, new Application()->getName());
    }
}
