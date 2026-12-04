<?php

declare(strict_types=1);

/*
 * This file is part of the Enabel Coding Standard.
 * Copyright (c) Enabel <https://github.com/Enabel>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enabel\CodingStandard\Tests\Command;

use Enabel\CodingStandard\Command\CiAddCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class CiAddCommandTest extends TestCase
{
    private string $tempDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/ci-add-command-test-' . uniqid();
        mkdir($this->tempDir);

        $this->writeComposerJson([
            'name' => 'enabel/test-project',
            'require' => ['php' => '>=8.4'],
        ]);

        file_put_contents($this->tempDir . '/.php-cs-fixer.dist.php', '<?php return [];');
        file_put_contents($this->tempDir . '/phpstan.neon', 'parameters:');
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);
    }

    public function testGeneratesGitHubFiles(): void
    {
        $tester = $this->execute();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertFileExists($this->tempDir . '/.github/workflows/ci.yml');

        $dockerfile = (string) file_get_contents($this->tempDir . '/.github/ci/Dockerfile');
        self::assertStringContainsString('php:8.4', $dockerfile);
    }

    public function testExistingCiReturnsFailure(): void
    {
        $this->writeExistingWorkflow();

        $tester = $this->execute();

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('already exists', $tester->getDisplay());
        self::assertSame('name: CI', file_get_contents($this->tempDir . '/.github/workflows/ci.yml'));
    }

    public function testForceOverwritesExistingCi(): void
    {
        $this->writeExistingWorkflow();

        $tester = $this->execute(['--force' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('composer audit', (string) file_get_contents($this->tempDir . '/.github/workflows/ci.yml'));
    }

    public function testDetectsMariaDbFromCompose(): void
    {
        file_put_contents($this->tempDir . '/compose.yaml', "services:\n  database:\n    image: mariadb:\${MARIADB_VERSION:-12.3}\n");

        $this->execute();

        self::assertStringContainsString('mariadb:12.3', (string) file_get_contents($this->tempDir . '/.github/workflows/ci.yml'));
    }

    /**
     * @param array<string, bool|string> $input
     */
    private function execute(array $input = []): CommandTester
    {
        $tester = $this->createCommandTester();
        $tester->execute(array_merge(['--output-dir' => $this->tempDir], $input), ['interactive' => false]);

        return $tester;
    }

    private function writeExistingWorkflow(): void
    {
        $this->filesystem->mkdir($this->tempDir . '/.github/workflows');
        file_put_contents($this->tempDir . '/.github/workflows/ci.yml', 'name: CI');
    }

    private function createCommandTester(): CommandTester
    {
        return new CommandTester(new CiAddCommand());
    }

    /**
     * @param array<string, mixed> $data
     */
    private function writeComposerJson(array $data): void
    {
        file_put_contents(
            $this->tempDir . '/composer.json',
            json_encode($data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES),
        );
    }
}
