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

final class DockerComposeGenerator extends AbstractGenerator
{
    public function generate(Configuration $config): array
    {
        $variables = [
            'hasDatabase' => $config->hasDatabase(),
            'databaseImage' => $config->getDatabaseImage(),
            'databaseEnvVars' => $config->getDatabaseEnvVars(),
            'includeDbAdmin' => $config->includeDbAdmin && $config->hasDatabase(),
        ];

        return [
            'compose.yaml' => $this->render('docker/compose.yaml.tpl', $variables),
            'compose.override.yaml' => $this->render('docker/compose.override.yaml.tpl', $variables),
            '.symfony.local.yaml' => $this->render('docker/symfony.local.yaml.tpl', $variables),
        ];
    }

    /**
     * Symfony projects run with the Symfony CLI web server; Docker Compose
     * only provides the services (database, redis, mailer).
     */
    public function supports(Configuration $config): bool
    {
        return $config->isSymfonyProject;
    }

    public function getTargetFiles(): array
    {
        return ['compose.yaml', 'compose.override.yaml', '.symfony.local.yaml'];
    }
}
