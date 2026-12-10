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
use Enabel\CodingStandard\Generator\AgentsMdGenerator;
use Enabel\CodingStandard\Template\TemplateRenderer;
use PHPUnit\Framework\TestCase;

final class AgentsMdGeneratorTest extends TestCase
{
    private AgentsMdGenerator $generator;
    private string $tempDir;

    protected function setUp(): void
    {
        $templatesPath = dirname(__DIR__, 2) . '/templates';
        $renderer = new TemplateRenderer($templatesPath);
        $this->generator = new AgentsMdGenerator($renderer);
        $this->tempDir = sys_get_temp_dir() . '/agents-md-test-' . uniqid();
        mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        $agentsFile = $this->tempDir . '/AGENTS.md';
        if (file_exists($agentsFile)) {
            unlink($agentsFile);
        }
        rmdir($this->tempDir);
    }

    public function testSupportsAlwaysReturnsTrue(): void
    {
        $config = $this->createConfiguration();

        self::assertTrue($this->generator->supports($config));
    }

    public function testGenerateCreatesFullFileWhenNoExisting(): void
    {
        $config = $this->createConfiguration();

        $files = $this->generator->generate($config);

        self::assertArrayHasKey('AGENTS.md', $files);
        self::assertStringContainsString('# AGENTS.md', $files['AGENTS.md']);
    }

    public function testGenerateIncludesSymfonySectionsForSymfonyProject(): void
    {
        $config = $this->createConfiguration(isSymfonyProject: true);

        $files = $this->generator->generate($config);
        $content = $files['AGENTS.md'];

        self::assertStringContainsString('Controllers MUST be invokable', $content);
        self::assertStringContainsString('ULID', $content);
        self::assertStringContainsString('DateTimeImmutable', $content);
        self::assertStringContainsString('Messenger', $content);
        self::assertStringContainsString('Flysystem', $content);
        self::assertStringContainsString('LiipImagineBundle', $content);
        self::assertStringContainsString('Stimulus', $content);
        self::assertStringContainsString('Twig Components', $content);
        self::assertStringContainsString('Live Components', $content);
    }

    public function testGenerateExcludesSymfonySectionsForNonSymfonyProject(): void
    {
        $config = $this->createConfiguration(isSymfonyProject: false);

        $files = $this->generator->generate($config);
        $content = $files['AGENTS.md'];

        self::assertStringNotContainsString('Controllers MUST be invokable', $content);
        self::assertStringNotContainsString('Stimulus', $content);
        self::assertStringContainsString('Conventional commits', $content);
        self::assertStringContainsString('TDD', $content);
    }

    public function testGenerateTellsSymfonyAgentsToDiscoverInsteadOfGuessing(): void
    {
        $config = $this->createConfiguration(isSymfonyProject: true);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringContainsString('debug:autowiring', $content);
        self::assertStringContainsString('lint:container', $content);
    }

    public function testGenerateOmitsSymfonyDiscoveryForNonSymfonyProject(): void
    {
        $config = $this->createConfiguration(isSymfonyProject: false);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringNotContainsString('debug:autowiring', $content);
    }

    public function testGenerateDiscouragesMocks(): void
    {
        $config = $this->createConfiguration();

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringNotContainsString('Use mocks and stubs appropriately', $content);
        self::assertStringContainsString('Avoid mocks', $content);
    }

    public function testGenerateSectionAlsoCarriesDiscoveryAndMockRules(): void
    {
        file_put_contents($this->tempDir . '/AGENTS.md', "# AGENTS.md\n\nExisting instructions.\n");
        $config = $this->createConfiguration(isSymfonyProject: true, outputDir: $this->tempDir);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringContainsString('debug:autowiring', $content);
        self::assertStringContainsString('Avoid mocks', $content);
    }

    public function testGenerateUsesConfiguredPaths(): void
    {
        $config = $this->createConfiguration(srcPath: 'lib', testsPath: 'spec');

        $files = $this->generator->generate($config);
        $content = $files['AGENTS.md'];

        self::assertStringContainsString('lib/', $content);
        self::assertStringContainsString('spec/', $content);
    }

    public function testGenerateAppendsToExistingFile(): void
    {
        $existingContent = "# AGENTS.md\n\nExisting instructions for the team.\n";
        file_put_contents($this->tempDir . '/AGENTS.md', $existingContent);

        $config = $this->createConfiguration(outputDir: $this->tempDir);

        $files = $this->generator->generate($config);
        $content = $files['AGENTS.md'];

        self::assertStringContainsString('Existing instructions for the team.', $content);
        self::assertStringContainsString('<!-- BEGIN ENABEL CODING STANDARD -->', $content);
        self::assertStringContainsString('## Project Conventions', $content);
        self::assertStringContainsString('<!-- END ENABEL CODING STANDARD -->', $content);
    }

    public function testGenerateReplacesExistingSectionOnRerun(): void
    {
        $existingContent = "# AGENTS.md\n\nCustom rules.\n\n<!-- BEGIN ENABEL CODING STANDARD -->\nOld content\n<!-- END ENABEL CODING STANDARD -->\n";
        file_put_contents($this->tempDir . '/AGENTS.md', $existingContent);

        $config = $this->createConfiguration(outputDir: $this->tempDir);

        $files = $this->generator->generate($config);
        $content = $files['AGENTS.md'];

        self::assertStringContainsString('Custom rules.', $content);
        self::assertStringNotContainsString('Old content', $content);
        self::assertStringContainsString('## Project Conventions', $content);
        self::assertSame(1, substr_count($content, '<!-- BEGIN ENABEL CODING STANDARD -->'));
    }

    public function testGenerateStatesHowToRunPhpInsteadOfAskingToAnalyze(): void
    {
        $config = $this->createConfiguration(isSymfonyProject: true);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringNotContainsString('analyze the project setup', $content);
        self::assertStringContainsString('PHP runs on the host through the Symfony CLI', $content);
        self::assertStringContainsString('symfony console about', $content);
        self::assertStringNotContainsString('bin/console', $content);
    }

    public function testGenerateOmitsSymfonyOnlyFactsForNonSymfonyProject(): void
    {
        $config = $this->createConfiguration(isSymfonyProject: false);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringNotContainsString('symfony console', $content);
        self::assertStringNotContainsString('Docker Compose', $content);
        self::assertStringNotContainsString('KernelTestCase', $content);
        self::assertStringContainsString('Avoid mocks: use real objects', $content);
    }

    public function testGenerateMentionsMakefileOnlyWhenGenerated(): void
    {
        $without = $this->generator->generate($this->createConfiguration())['AGENTS.md'];
        $with = $this->generator->generate($this->createConfiguration(includeMakefile: true))['AGENTS.md'];

        self::assertStringNotContainsString('Makefile', $without);
        self::assertStringContainsString('The Makefile wraps the common tasks', $with);
    }

    public function testGenerateSectionFollowsTheSameConditions(): void
    {
        file_put_contents($this->tempDir . '/AGENTS.md', "# AGENTS.md\n\nExisting instructions.\n");
        $config = $this->createConfiguration(isSymfonyProject: false, outputDir: $this->tempDir);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringNotContainsString('analyze the project setup', $content);
        self::assertStringNotContainsString('symfony console', $content);
        self::assertStringNotContainsString('KernelTestCase', $content);
        self::assertStringNotContainsString('Makefile', $content);
        self::assertStringContainsString('PHP runs on the host through the Symfony CLI', $content);
    }

    public function testGenerateDoesNotNameToolsThatMayNotBeConfigured(): void
    {
        $content = $this->generator->generate($this->createConfiguration())['AGENTS.md'];

        self::assertStringNotContainsString('(PHPStan, PHP-CS-Fixer, Rector)', $content);
        self::assertStringNotContainsString('implementation plan', $content);
    }

    public function testGenerateSectionCarriesTheSameRulesAsTheFullFile(): void
    {
        file_put_contents($this->tempDir . '/AGENTS.md', "# AGENTS.md\n\nExisting instructions.\n");
        $config = $this->createConfiguration(isSymfonyProject: true, outputDir: $this->tempDir);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringContainsString('Run the full test suite before committing', $content);
        self::assertStringContainsString('Prefer integration tests', $content);
        self::assertStringContainsString('Read the installed source', $content);
        self::assertStringContainsString("\n### Language\n", $content);
        self::assertStringContainsString("\n#### Controllers\n", $content);
        self::assertStringNotContainsString("\n## Language\n", $content);
        self::assertSame(1, substr_count($content, '# AGENTS.md'));
    }

    public function testGenerateScopesHouseConventions(): void
    {
        $content = $this->generator->generate($this->createConfiguration(isSymfonyProject: true))['AGENTS.md'];

        self::assertStringContainsString('New entities use a ULID identifier', $content);
        self::assertStringNotContainsString('TimestampableInterface', $content);
        self::assertStringContainsString('No SPA frameworks', $content);
    }

    public function testGenerateFullFileIsReplacedInPlaceOnRerun(): void
    {
        $config = $this->createConfiguration(isSymfonyProject: true, outputDir: $this->tempDir);

        $first = $this->generator->generate($config)['AGENTS.md'];
        file_put_contents($this->tempDir . '/AGENTS.md', $first);
        $second = $this->generator->generate($config)['AGENTS.md'];

        self::assertSame($first, $second);
        self::assertSame(1, substr_count($second, '<!-- BEGIN ENABEL CODING STANDARD -->'));
        self::assertSame(1, substr_count($second, 'Conventional commits'));
    }

    public function testGenerateReplacesFullFileGeneratedWithoutMarkers(): void
    {
        $legacy = <<<'MD'
            # AGENTS.md

            Instructions for AI agents working on this project.

            ## Language

            - Commit messages must be in English
            - Do not add "Co-Authored-By" trailers to commit messages

            ## Development Workflow

            ### Adding a Feature
            1. Write an implementation plan first

            ## What to Avoid

            - Over-engineering when a simple solution exists
            - Ignoring existing project conventions

            ## Team notes

            Keep me.

            MD;
        file_put_contents($this->tempDir . '/AGENTS.md', $legacy);
        $config = $this->createConfiguration(outputDir: $this->tempDir);

        $content = $this->generator->generate($config)['AGENTS.md'];

        self::assertStringNotContainsString('Write an implementation plan first', $content);
        self::assertStringNotContainsString('Co-Authored-By', $content);
        self::assertStringContainsString("## Team notes\n\nKeep me.", $content);
        self::assertStringStartsWith("# AGENTS.md\n\nInstructions for AI agents working on this project.\n", $content);
        self::assertSame(1, substr_count($content, '<!-- BEGIN ENABEL CODING STANDARD -->'));
        self::assertSame(1, substr_count($content, 'Over-engineering when a simple solution exists'));
    }

    public function testGenerateDoesNotBanTheFrameworkItRecommends(): void
    {
        $content = $this->generator->generate($this->createConfiguration(isSymfonyProject: true))['AGENTS.md'];

        self::assertStringNotContainsString('Suggesting JS frameworks', $content);
        self::assertStringContainsString('Suggesting SPA frameworks', $content);
    }

    public function testGetTargetFilesReturnsExpectedFiles(): void
    {
        self::assertSame(['AGENTS.md'], $this->generator->getTargetFiles());
    }

    private function createConfiguration(
        bool $isSymfonyProject = false,
        string $srcPath = 'src',
        string $testsPath = 'tests',
        ?string $outputDir = null,
        bool $includeMakefile = false,
    ): Configuration {
        return new Configuration(
            projectName: 'test-project',
            phpVersion: '8.4',
            phpstanLevel: 9,
            isSymfonyProject: $isSymfonyProject,
            includeCi: false,
            includeMakefile: $includeMakefile,
            includePhpCsFixer: false,
            includePhpStan: false,
            includeRector: false,
            includePhpUnit: false,
            srcPath: $srcPath,
            testsPath: $testsPath,
            outputDir: $outputDir ?? $this->tempDir,
            conflictResolution: ConflictResolution::ASK,
        );
    }
}
