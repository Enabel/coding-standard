<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard;

use Composer\InstalledVersions;
use Enabel\CodingStandard\Command\CiAddCommand;
use Enabel\CodingStandard\Command\CiUpdateCommand;
use Enabel\CodingStandard\Command\InitCommand;
use Symfony\Component\Console\Application as BaseApplication;

final class Application extends BaseApplication
{
    public const string NAME = 'Enabel Coding Standard Initializer';
    public const string PACKAGE_NAME = 'enabel/coding-standard';
    public const string UNKNOWN_VERSION = 'UNKNOWN';

    public function __construct()
    {
        parent::__construct(self::NAME, self::resolveVersion(self::PACKAGE_NAME));
        $this->setDefaultCommand('init');
    }

    /**
     * Returns UNKNOWN_VERSION instead of throwing when the package is not registered in Composer's
     * installed data (e.g. sources loaded through a host project's own autoload mapping).
     */
    public static function resolveVersion(string $packageName): string
    {
        if (!InstalledVersions::isInstalled($packageName)) {
            return self::UNKNOWN_VERSION;
        }

        return InstalledVersions::getPrettyVersion($packageName) ?? self::UNKNOWN_VERSION;
    }

    protected function getDefaultCommands(): array
    {
        return array_merge(parent::getDefaultCommands(), [
            new InitCommand(),
            new CiUpdateCommand(),
            new CiAddCommand(),
        ]);
    }
}
