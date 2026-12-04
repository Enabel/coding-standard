<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Tests\Generator;

use Enabel\CodingStandard\Config\Configuration;
use Enabel\CodingStandard\Config\ConflictResolution;
use Enabel\CodingStandard\Generator\GitHubActionsGenerator;
use Enabel\CodingStandard\Template\TemplateRenderer;
use Enabel\CodingStandard\Tests\DigTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class GitHubActionsGeneratorTest extends TestCase
{
    use DigTrait;

    private GitHubActionsGenerator $generator;

    protected function setUp(): void
    {
        $templatesPath = dirname(__DIR__, 2) . '/templates';
        $renderer = new TemplateRenderer($templatesPath);
        $this->generator = new GitHubActionsGenerator($renderer);
    }

    public function testSupportsWhenCiIncluded(): void
    {
        self::assertTrue($this->generator->supports($this->createConfiguration()));
    }

    public function testDoesNotSupportWhenCiExcluded(): void
    {
        self::assertFalse($this->generator->supports($this->createConfiguration(includeCi: false)));
    }

    public function testGenerateReturnsTwoFiles(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        self::assertArrayHasKey('.github/workflows/ci.yml', $files);
        self::assertArrayHasKey('.github/ci/Dockerfile', $files);
    }

    public function testDockerfileProvidesPhpPcovAndComposer(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        self::assertStringContainsString('php:8.4-cli', $files['.github/ci/Dockerfile']);
        self::assertStringContainsString('pcov', $files['.github/ci/Dockerfile']);
        self::assertStringContainsString('composer', $files['.github/ci/Dockerfile']);
    }

    public function testCiRunsPhpUnitFromBinForSymfony(): void
    {
        $files = $this->generator->generate($this->createConfiguration(isSymfony: true));

        self::assertStringContainsString('run: bin/phpunit --testdox', $files['.github/workflows/ci.yml']);
    }

    public function testCiRunsPhpUnitFromVendorForLibraries(): void
    {
        $files = $this->generator->generate($this->createConfiguration(isSymfony: false));

        self::assertStringContainsString('run: vendor/bin/phpunit --testdox', $files['.github/workflows/ci.yml']);
    }

    public function testCiContainsBuildImageJob(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        $ci = $files['.github/workflows/ci.yml'];
        self::assertStringContainsString('build-image:', $ci);
        self::assertStringContainsString('docker/build-push-action@v6', $ci);
    }

    public function testCiContainsPackagesWritePermission(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        self::assertStringContainsString('packages: write', $files['.github/workflows/ci.yml']);
    }

    public function testCiDoesNotContainSetupPhp(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        self::assertStringNotContainsString('shivammathur/setup-php', $files['.github/workflows/ci.yml']);
    }

    public function testCiJobsUseContainer(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        $ci = $files['.github/workflows/ci.yml'];
        self::assertStringContainsString('container:', $ci);
        self::assertStringContainsString('image: ${{ needs.build-image.outputs.image }}', $ci);
    }

    public function testCiWithDatabaseUsesDatabaseHostname(): void
    {
        $config = $this->createConfiguration(databaseVersion: '11.4');

        $files = $this->generator->generate($config);

        $ci = $files['.github/workflows/ci.yml'];
        self::assertStringContainsString('database', $ci);
        self::assertStringContainsString('DATABASE_URL:', $ci);
    }

    public function testCiWithDatabaseDoesNotExposePorts(): void
    {
        $config = $this->createConfiguration(databaseVersion: '11.4');

        $files = $this->generator->generate($config);

        self::assertStringNotContainsString('ports:', $files['.github/workflows/ci.yml']);
    }

    public function testCiWithMariaDbUsesHealthcheckScriptAndPdoMysql(): void
    {
        $files = $this->generator->generate($this->createConfiguration(databaseVersion: '11.8'));

        $workflow = Yaml::parse($files['.github/workflows/ci.yml']);
        self::assertSame('mariadb:11.8', self::dig($workflow, 'jobs', 'test', 'services', 'database', 'image'));
        $options = self::dig($workflow, 'jobs', 'test', 'services', 'database', 'options');
        self::assertIsString($options);
        self::assertStringContainsString('--health-cmd="healthcheck.sh --connect --innodb_initialized"', $options);
        self::assertStringContainsString('mysql://root@database:3306/app?serverVersion=11.8-MariaDB', $files['.github/workflows/ci.yml']);

        self::assertStringContainsString('pdo_mysql', $files['.github/ci/Dockerfile']);
    }

    public function testCiWithoutDatabaseHasNoDatabaseService(): void
    {
        $files = $this->generator->generate($this->createConfiguration());

        $workflow = Yaml::parse($files['.github/workflows/ci.yml']);
        self::assertArrayNotHasKey('services', self::digArray($workflow, 'jobs', 'test'));
        self::assertStringNotContainsString('pdo_mysql', $files['.github/ci/Dockerfile']);
    }

    public function testCiWithSymfonyHasLintJob(): void
    {
        $config = $this->createConfiguration(isSymfony: true);

        $files = $this->generator->generate($config);

        $ci = $files['.github/workflows/ci.yml'];
        self::assertStringContainsString('lint:', $ci);
        self::assertStringContainsString('lint:yaml', $ci);
        self::assertStringContainsString('lint:twig', $ci);
    }

    public function testCiWithoutSymfonyHasNoLintJob(): void
    {
        $config = $this->createConfiguration(isSymfony: false);

        $files = $this->generator->generate($config);

        self::assertStringNotContainsString('lint:', $files['.github/workflows/ci.yml']);
    }

    public function testCiContainsGhcrImage(): void
    {
        $config = $this->createConfiguration(phpVersion: '8.4');

        $files = $this->generator->generate($config);

        self::assertStringContainsString('ghcr.io/${GITHUB_REPOSITORY,,}/ci:php8.4', $files['.github/workflows/ci.yml']);
    }

    public function testCiJobsNeedBuildImage(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        $ci = $files['.github/workflows/ci.yml'];
        self::assertStringContainsString('needs: [build-image]', $ci);
        self::assertStringContainsString('needs: [build-image, build]', $ci);
    }

    public function testCiAuditsLockedDependencies(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        self::assertStringContainsString('composer audit --locked --abandoned=report', $files['.github/workflows/ci.yml']);
    }

    public function testGetTargetFilesReturnsBothFiles(): void
    {
        $expected = ['.github/workflows/ci.yml', '.github/ci/Dockerfile'];

        self::assertSame($expected, $this->generator->getTargetFiles());
    }

    private function createConfiguration(
        bool $includeCi = true,
        string $phpVersion = '8.4',
        bool $isSymfony = true,
        bool $includePhpCsFixer = true,
        bool $includePhpStan = true,
        ?string $databaseVersion = null,
    ): Configuration {
        return new Configuration(
            projectName: 'test-project',
            phpVersion: $phpVersion,
            phpstanLevel: 9,
            isSymfonyProject: $isSymfony,
            includeCi: $includeCi,
            includeMakefile: false,
            includePhpCsFixer: $includePhpCsFixer,
            includePhpStan: $includePhpStan,
            includeRector: false,
            includePhpUnit: true,
            srcPath: 'src',
            testsPath: 'tests',
            outputDir: '.',
            conflictResolution: ConflictResolution::ASK,
            databaseVersion: $databaseVersion,
        );
    }
}
