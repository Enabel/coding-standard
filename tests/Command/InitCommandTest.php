<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Tests\Command;

use Enabel\CodingStandard\Command\InitCommand;
use Enabel\CodingStandard\Tests\DigTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class InitCommandTest extends TestCase
{
    use DigTrait;

    private string $tempDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/init-command-test-' . uniqid();
        mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);
    }

    public function testSymfonyProjectGetsMariadbByDefault(): void
    {
        $tester = $this->executeCommand(['--symfony' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());

        $compose = (string) file_get_contents($this->tempDir . '/compose.yaml');
        self::assertStringContainsString('mariadb:11.8', $compose);
        self::assertStringContainsString('MYSQL_DATABASE', $compose);

        self::assertFileExists($this->tempDir . '/.symfony.local.yaml');
        self::assertFileDoesNotExist($this->tempDir . '/Dockerfile');
        self::assertStringContainsString('pdo_mysql', (string) file_get_contents($this->tempDir . '/.github/ci/Dockerfile'));
    }

    public function testDatabaseVersionCanBeOverridden(): void
    {
        $tester = $this->executeCommand([
            '--symfony' => true,
            '--database-version' => '11.4',
        ]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());

        $compose = (string) file_get_contents($this->tempDir . '/compose.yaml');
        self::assertStringContainsString('mariadb:11.4', $compose);
    }

    public function testNoDatabaseOptionSkipsDatabase(): void
    {
        $tester = $this->executeCommand([
            '--symfony' => true,
            '--database' => false,
        ]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());

        $compose = (string) file_get_contents($this->tempDir . '/compose.yaml');
        self::assertStringNotContainsString('mariadb', $compose);
        self::assertStringContainsString('redis', $compose);
    }

    public function testNonSymfonyProjectHasNoDatabase(): void
    {
        $tester = $this->executeCommand(['--no-symfony' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertFileDoesNotExist($this->tempDir . '/compose.yaml');
    }

    public function testPhpVersionDefaultsToLatestSupported(): void
    {
        $tester = $this->executeCommand(['--symfony' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('php:8.5-cli', (string) file_get_contents($this->tempDir . '/.github/ci/Dockerfile'));
    }

    public function testNoCiOptionSkipsGitHubActions(): void
    {
        $this->executeCommand(['--symfony' => true, '--ci' => false]);

        self::assertFileDoesNotExist($this->tempDir . '/.github/workflows/ci.yml');
    }

    public function testMakefileRunsPhpUnitFromVendorForLibraries(): void
    {
        $this->executeCommand(['--no-symfony' => true]);

        $makefile = (string) file_get_contents($this->tempDir . '/Makefile');
        self::assertStringContainsString('$(PHP) vendor/bin/phpunit', $makefile);
        self::assertStringContainsString("$(PHP) vendor/bin/phpunit\n\ntest-coverage:", $makefile);
    }

    public function testMakefileHasNoServerTargetsForLibraries(): void
    {
        $this->executeCommand(['--no-symfony' => true]);

        $makefile = (string) file_get_contents($this->tempDir . '/Makefile');
        self::assertStringNotContainsString('run:', $makefile);
        self::assertStringNotContainsString('docker compose', $makefile);
        self::assertStringNotContainsString('server:start', $makefile);
        self::assertStringContainsString('install:', $makefile);
    }

    public function testMakefileRunsPhpUnitFromBinForSymfony(): void
    {
        $this->executeCommand(['--symfony' => true]);

        $makefile = (string) file_get_contents($this->tempDir . '/Makefile');
        self::assertStringContainsString('$(PHP) bin/phpunit', $makefile);
        self::assertStringContainsString('symfony server:start', str_replace('$(SYMFONY_CLI)', 'symfony', $makefile));
    }

    public function testComposerTestScriptUsesVendorPhpUnitForLibraries(): void
    {
        file_put_contents($this->tempDir . '/composer.json', '{"name": "enabel/lib"}');

        $this->executeCommand(['--no-symfony' => true, '--force' => true]);

        $composer = json_decode((string) file_get_contents($this->tempDir . '/composer.json'), true);
        self::assertSame('vendor/bin/phpunit', self::dig($composer, 'scripts', 'test'));
    }

    public function testDetectsSymfonyFromComposerJson(): void
    {
        file_put_contents($this->tempDir . '/composer.json', '{"require": {"symfony/framework-bundle": "8.2.*"}}');

        $this->executeCommand(['--skip-existing' => true]);

        self::assertFileExists($this->tempDir . '/compose.yaml');
    }

    public function testNoSymfonyOverridesDetection(): void
    {
        file_put_contents($this->tempDir . '/composer.json', '{"require": {"symfony/framework-bundle": "8.2.*"}}');

        $this->executeCommand(['--no-symfony' => true, '--skip-existing' => true]);

        self::assertFileDoesNotExist($this->tempDir . '/compose.yaml');
    }

    /**
     * @param array<string, bool|string> $input
     */
    private function executeCommand(array $input = []): CommandTester
    {
        $command = new InitCommand();
        $tester = new CommandTester($command);
        $tester->execute(
            array_merge(['--output-dir' => $this->tempDir], $input),
            ['interactive' => false],
        );

        return $tester;
    }
}
