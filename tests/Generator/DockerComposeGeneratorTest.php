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
use Enabel\CodingStandard\Generator\DockerComposeGenerator;
use Enabel\CodingStandard\Template\TemplateRenderer;
use Enabel\CodingStandard\Tests\DigTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class DockerComposeGeneratorTest extends TestCase
{
    use DigTrait;

    private DockerComposeGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new DockerComposeGenerator(new TemplateRenderer(dirname(__DIR__, 2) . '/templates'));
    }

    public function testSupportsSymfonyProject(): void
    {
        self::assertTrue($this->generator->supports($this->createConfiguration()));
    }

    public function testSupportsSymfonyProjectWithoutDatabase(): void
    {
        self::assertTrue($this->generator->supports($this->createConfiguration(databaseVersion: null)));
    }

    public function testDoesNotSupportNonSymfonyProject(): void
    {
        self::assertFalse($this->generator->supports($this->createConfiguration(isSymfonyProject: false)));
    }

    public function testGeneratesServicesForSymfonyCli(): void
    {
        $files = $this->generator->generate($this->createConfiguration());

        self::assertSame(['compose.yaml', 'compose.override.yaml', '.symfony.local.yaml'], array_keys($files));

        $compose = $this->parse($files['compose.yaml']);
        self::assertSame(['database', 'redis'], array_keys(self::digArray($compose, 'services')));
        self::assertSame('mariadb:11.8', self::dig($compose, 'services', 'database', 'image'));
        self::assertSame('1', self::dig($compose, 'services', 'database', 'environment', 'MARIADB_AUTO_UPGRADE'));
        self::assertSame(['CMD', 'healthcheck.sh', '--connect', '--innodb_initialized'], self::dig($compose, 'services', 'database', 'healthcheck', 'test'));
        self::assertArrayHasKey('database_data', self::digArray($compose, 'volumes'));
    }

    public function testOverrideExposesPortsAndAddsMailerAndPhpMyAdmin(): void
    {
        $files = $this->generator->generate($this->createConfiguration(includeDbAdmin: true));

        $override = $this->parse($files['compose.override.yaml']);
        self::assertSame(['3306'], self::dig($override, 'services', 'database', 'ports'));
        self::assertSame(['6379'], self::dig($override, 'services', 'redis', 'ports'));
        self::assertArrayHasKey('mailer', self::digArray($override, 'services'));
        self::assertSame('database', self::dig($override, 'services', 'phpmyadmin', 'environment', 'PMA_HOST'));
    }

    public function testOverrideOmitsPhpMyAdminWhenNotRequested(): void
    {
        $files = $this->generator->generate($this->createConfiguration());

        self::assertArrayNotHasKey('phpmyadmin', self::digArray($this->parse($files['compose.override.yaml']), 'services'));
    }

    public function testWithoutDatabaseOnlyRedisAndMailer(): void
    {
        $files = $this->generator->generate($this->createConfiguration(databaseVersion: null, includeDbAdmin: true));

        $compose = $this->parse($files['compose.yaml']);
        self::assertSame(['redis'], array_keys(self::digArray($compose, 'services')));
        self::assertArrayNotHasKey('volumes', $compose);

        $override = $this->parse($files['compose.override.yaml']);
        self::assertSame(['mailer', 'redis'], array_keys(self::digArray($override, 'services')));
    }

    public function testSymfonyLocalYamlStartsDockerComposeAndMessenger(): void
    {
        $content = $this->generator->generate($this->createConfiguration())['.symfony.local.yaml'];

        self::assertStringContainsString('docker_compose: ~', $content);
        self::assertStringContainsString('messenger_consume_async: ~', $content);
    }

    /**
     * @return array<mixed>
     */
    private function parse(string $yaml): array
    {
        $data = Yaml::parse($yaml);
        self::assertIsArray($data);

        return $data;
    }

    private function createConfiguration(
        bool $isSymfonyProject = true,
        ?string $databaseVersion = '11.8',
        bool $includeDbAdmin = false,
    ): Configuration {
        return new Configuration(
            projectName: 'test-project',
            phpVersion: '8.5',
            phpstanLevel: 9,
            isSymfonyProject: $isSymfonyProject,
            includeCi: false,
            includeMakefile: false,
            includePhpCsFixer: false,
            includePhpStan: false,
            includeRector: false,
            includePhpUnit: false,
            srcPath: 'src',
            testsPath: 'tests',
            outputDir: sys_get_temp_dir(),
            conflictResolution: ConflictResolution::REPLACE,
            databaseVersion: $databaseVersion,
            includeDbAdmin: $includeDbAdmin,
        );
    }
}
