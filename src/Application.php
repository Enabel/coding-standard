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

    public function __construct()
    {
        parent::__construct(self::NAME, InstalledVersions::getPrettyVersion(self::PACKAGE_NAME) ?? 'UNKNOWN');
        $this->setDefaultCommand('init');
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
