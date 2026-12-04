<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Config;

final readonly class Configuration
{
    /**
     * PHP versions offered for new projects: only those still supported by Upsun
     * (8.3 and below are end of life).
     *
     * @see https://developer.upsun.com/docs/languages/php
     */
    public const array PHP_VERSIONS = ['8.4', '8.5'];

    public const string DEFAULT_PHP_VERSION = '8.5';

    /**
     * MariaDB is the only database supported: versions currently offered by Upsun.
     *
     * @see https://developer.upsun.com/docs/add-services/mysql
     */
    public const array MARIADB_VERSIONS = ['12.3', '11.8', '11.4'];

    /**
     * The most recent LTS rather than the most recent release
     * (MariaDB 12.3 is a short-term rolling release).
     */
    public const string DEFAULT_MARIADB_VERSION = '11.8';

    public function __construct(
        public string $projectName,
        public string $phpVersion,
        public int $phpstanLevel,
        public bool $isSymfonyProject,
        public bool $includeCi,
        public bool $includeMakefile,
        public bool $includePhpCsFixer,
        public bool $includePhpStan,
        public bool $includeRector,
        public bool $includePhpUnit,
        public string $srcPath,
        public string $testsPath,
        public string $outputDir,
        public ConflictResolution $conflictResolution,
        public ?string $databaseVersion = null,
        public bool $includeDbAdmin = false,
        public bool $includeFoundry = false,
    ) {
    }

    public function getPhpVersionNumber(): string
    {
        return str_replace('.', '', $this->phpVersion);
    }

    public function hasAnyTool(): bool
    {
        return $this->includePhpCsFixer
            || $this->includePhpStan
            || $this->includeRector;
    }

    /**
     * The database is MariaDB; a null version means no database.
     */
    public function hasDatabase(): bool
    {
        return null !== $this->databaseVersion;
    }

    public function getDatabaseImage(): string
    {
        return $this->hasDatabase() ? sprintf('mariadb:%s', $this->databaseVersion) : '';
    }

    public function getDatabaseUrl(string $host = '127.0.0.1'): string
    {
        if (!$this->hasDatabase()) {
            return '';
        }

        return sprintf('mysql://root@%s:3306/app?serverVersion=%s-MariaDB', $host, $this->databaseVersion);
    }

    /**
     * @return array<string, string>
     */
    public function getDatabaseEnvVars(): array
    {
        if (!$this->hasDatabase()) {
            return [];
        }

        return [
            'MYSQL_DATABASE' => 'app',
            'MYSQL_PASSWORD' => 'password123',
            'MYSQL_ALLOW_EMPTY_PASSWORD' => 'yes',
        ];
    }
}
