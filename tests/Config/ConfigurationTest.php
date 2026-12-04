<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Tests\Config;

use Enabel\CodingStandard\Config\Configuration;
use Enabel\CodingStandard\Config\ConflictResolution;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    public function testGetPhpVersionNumber(): void
    {
        $config = $this->createConfiguration(phpVersion: '8.3');

        self::assertSame('83', $config->getPhpVersionNumber());
    }

    public function testHasAnyToolReturnsTrueWhenPhpCsFixerEnabled(): void
    {
        $config = $this->createConfiguration(includePhpCsFixer: true);

        self::assertTrue($config->hasAnyTool());
    }

    public function testHasAnyToolReturnsTrueWhenPhpStanEnabled(): void
    {
        $config = $this->createConfiguration(includePhpStan: true);

        self::assertTrue($config->hasAnyTool());
    }

    public function testHasAnyToolReturnsTrueWhenRectorEnabled(): void
    {
        $config = $this->createConfiguration(includeRector: true);

        self::assertTrue($config->hasAnyTool());
    }

    public function testHasAnyToolReturnsFalseWhenNoToolEnabled(): void
    {
        $config = $this->createConfiguration();

        self::assertFalse($config->hasAnyTool());
    }

    public function testHasDatabaseReturnsTrueWhenVersionSet(): void
    {
        $config = $this->createConfiguration(databaseVersion: '11.8');

        self::assertTrue($config->hasDatabase());
    }

    public function testHasDatabaseReturnsFalseWhenVersionIsNull(): void
    {
        $config = $this->createConfiguration();

        self::assertFalse($config->hasDatabase());
    }

    #[DataProvider('databaseProvider')]
    public function testMariaDbImageAndUrl(?string $version, string $image, string $url): void
    {
        $config = $this->createConfiguration(databaseVersion: $version);

        self::assertSame($image, $config->getDatabaseImage());
        self::assertSame($url, $config->getDatabaseUrl());
    }

    /**
     * @return iterable<string, array{?string, string, string}>
     */
    public static function databaseProvider(): iterable
    {
        yield 'mariadb' => ['11.8', 'mariadb:11.8', 'mysql://root@127.0.0.1:3306/app?serverVersion=11.8-MariaDB'];
        yield 'no database' => [null, '', ''];
    }

    public function testGetDatabaseUrlUsesGivenHost(): void
    {
        $config = $this->createConfiguration(databaseVersion: '12.3');

        self::assertSame('mysql://root@database:3306/app?serverVersion=12.3-MariaDB', $config->getDatabaseUrl('database'));
    }

    public function testGetDatabaseEnvVars(): void
    {
        $config = $this->createConfiguration(databaseVersion: '11.8');

        $expected = [
            'MYSQL_DATABASE' => 'app',
            'MYSQL_PASSWORD' => 'password123',
            'MYSQL_ALLOW_EMPTY_PASSWORD' => 'yes',
        ];

        self::assertSame($expected, $config->getDatabaseEnvVars());
    }

    public function testGetDatabaseEnvVarsIsEmptyWithoutDatabase(): void
    {
        self::assertSame([], $this->createConfiguration()->getDatabaseEnvVars());
    }

    public function testDefaultMariaDbVersionIsOffered(): void
    {
        self::assertContains(Configuration::DEFAULT_MARIADB_VERSION, Configuration::MARIADB_VERSIONS);
    }

    private function createConfiguration(
        string $projectName = 'test-project',
        string $phpVersion = '8.2',
        int $phpstanLevel = 5,
        bool $isSymfonyProject = false,
        bool $includeCi = false,
        bool $includeMakefile = false,
        bool $includePhpCsFixer = false,
        bool $includePhpStan = false,
        bool $includeRector = false,
        bool $includePhpUnit = false,
        string $srcPath = 'src',
        string $testsPath = 'tests',
        string $outputDir = '.',
        ConflictResolution $conflictResolution = ConflictResolution::ASK,
        ?string $databaseVersion = null,
        bool $includeFoundry = false,
    ): Configuration {
        return new Configuration(
            projectName: $projectName,
            phpVersion: $phpVersion,
            phpstanLevel: $phpstanLevel,
            isSymfonyProject: $isSymfonyProject,
            includeCi: $includeCi,
            includeMakefile: $includeMakefile,
            includePhpCsFixer: $includePhpCsFixer,
            includePhpStan: $includePhpStan,
            includeRector: $includeRector,
            includePhpUnit: $includePhpUnit,
            srcPath: $srcPath,
            testsPath: $testsPath,
            outputDir: $outputDir,
            conflictResolution: $conflictResolution,
            databaseVersion: $databaseVersion,
            includeFoundry: $includeFoundry,
        );
    }
}
