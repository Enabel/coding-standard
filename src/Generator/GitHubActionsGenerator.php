<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Generator;

use Enabel\CodingStandard\Config\Configuration;

final class GitHubActionsGenerator extends AbstractGenerator
{
    public function generate(Configuration $config): array
    {
        $variables = [
            'phpVersion' => $config->phpVersion,
            'isSymfony' => $config->isSymfonyProject,
            'includePhpCsFixer' => $config->includePhpCsFixer,
            'includePhpStan' => $config->includePhpStan,
            'includeRector' => $config->includeRector,
            'hasDatabase' => $config->hasDatabase(),
            'databaseImage' => $config->getDatabaseImage(),
            'databaseUrl' => $config->getDatabaseUrl('database'),
            'databaseEnvVars' => $config->getDatabaseEnvVars(),
        ];

        return [
            '.github/workflows/ci.yml' => $this->render('ci/github/workflows/ci.yml.tpl', $variables),
            '.github/ci/Dockerfile' => $this->render('ci/Dockerfile.tpl', $variables),
        ];
    }

    public function supports(Configuration $config): bool
    {
        return $config->includeCi;
    }

    public function getTargetFiles(): array
    {
        return ['.github/workflows/ci.yml', '.github/ci/Dockerfile'];
    }
}
