<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Detector;

final readonly class ProjectDetector
{
    public const string GITHUB_CI_FILE = '.github/workflows/ci.yml';

    public function __construct(
        private string $projectDir,
    ) {
    }

    public function hasGitHubCi(): bool
    {
        return file_exists($this->projectDir . '/' . self::GITHUB_CI_FILE);
    }

    /**
     * Detects the MariaDB version from compose.yaml, including the
     * `mariadb:${MARIADB_VERSION:-12.3}` form.
     */
    public function detectMariaDbVersion(): ?string
    {
        $composePath = $this->projectDir . '/compose.yaml';
        if (!file_exists($composePath)) {
            return null;
        }

        $content = file_get_contents($composePath);
        if (false === $content) {
            return null;
        }

        if (preg_match('/image:\s*mariadb:(?:\$\{\w+:-)?(\d+\.\d+)/', $content, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function hasPhpCsFixer(): bool
    {
        return file_exists($this->projectDir . '/.php-cs-fixer.dist.php');
    }

    public function hasPhpStan(): bool
    {
        return file_exists($this->projectDir . '/phpstan.neon');
    }

    public function hasRector(): bool
    {
        return file_exists($this->projectDir . '/rector.php');
    }

    public function hasPhpUnit(): bool
    {
        return file_exists($this->projectDir . '/phpunit.dist.xml');
    }

    public function getProjectName(): ?string
    {
        $composerJson = $this->readComposerJson();
        if (null === $composerJson) {
            return null;
        }

        $name = $composerJson['name'] ?? null;
        if (!\is_string($name)) {
            return null;
        }

        $parts = explode('/', $name);

        return end($parts);
    }

    public function getPhpVersion(): ?string
    {
        $composerJson = $this->readComposerJson();
        if (null === $composerJson) {
            return null;
        }

        $require = $composerJson['require'] ?? [];
        if (!\is_array($require)) {
            return null;
        }

        $constraint = $require['php'] ?? null;
        if (!\is_string($constraint)) {
            return null;
        }

        return $this->parsePhpConstraint($constraint);
    }

    public function isSymfonyProject(): bool
    {
        $composerJson = $this->readComposerJson();
        if (null === $composerJson) {
            return false;
        }

        $require = $composerJson['require'] ?? [];

        return \is_array($require) && isset($require['symfony/framework-bundle']);
    }

    private function parsePhpConstraint(string $constraint): ?string
    {
        // 8.3 is no longer offered for new projects but must stay detectable
        // so existing projects keep generating a matching CI.
        $supported = ['8.3', '8.4', '8.5'];

        if (preg_match('/(\d+\.\d+)/', $constraint, $matches)) {
            $version = $matches[1];
            if (\in_array($version, $supported, true)) {
                return $version;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readComposerJson(): ?array
    {
        return $this->readJsonFile($this->projectDir . '/composer.json');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJsonFile(string $path): ?array
    {
        if (!file_exists($path)) {
            return null;
        }

        $content = file_get_contents($path);
        if (false === $content) {
            return null;
        }

        /** @var array<string, mixed>|scalar|null $data */
        $data = json_decode($content, true);

        return \is_array($data) ? $data : null;
    }
}
