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

final class AgentsMdGenerator extends AbstractGenerator
{
    private const string MARKER_BEGIN = '<!-- BEGIN ENABEL CODING STANDARD -->';
    private const string MARKER_END = '<!-- END ENABEL CODING STANDARD -->';

    public function generate(Configuration $config): array
    {
        $variables = [
            'isSymfony' => $config->isSymfonyProject,
            'includeMakefile' => $config->includeMakefile,
            'srcPath' => $config->srcPath,
            'testsPath' => $config->testsPath,
        ];

        // The full file and the section merged into an existing file share one body,
        // wrapped in the same markers, so a later run replaces either of them in place
        $section = trim($this->render('agents-md-section.tpl', [
            'body' => trim($this->render('agents-md-body.tpl', $variables)),
        ]));

        $existingPath = $config->outputDir . '/AGENTS.md';
        if (file_exists($existingPath)) {
            $content = $this->mergeWithExisting((string) file_get_contents($existingPath), $section);
        } else {
            $content = $this->render('agents-md.tpl', ['section' => $section]);
        }

        return ['AGENTS.md' => $content];
    }

    public function supports(Configuration $config): bool
    {
        return true;
    }

    public function getTargetFiles(): array
    {
        return ['AGENTS.md'];
    }

    private function mergeWithExisting(string $existing, string $section): string
    {
        $marked = '/' . preg_quote(self::MARKER_BEGIN, '/') . '.*?' . preg_quote(self::MARKER_END, '/') . '/s';
        // Full files generated before the markers existed: the block from "## Language" to the end of "## What to Avoid"
        $unmarked = '/^## Language\n.*?^## What to Avoid\n\n(?:- [^\n]*\n?)+/ms';

        foreach ([$marked, $unmarked] as $pattern) {
            if (preg_match($pattern, $existing)) {
                return preg_replace_callback(
                    $pattern,
                    static fn (array $match): string => $section . (str_ends_with($match[0], "\n") ? "\n" : ''),
                    $existing,
                    1,
                ) ?? $existing;
            }
        }

        return rtrim($existing) . "\n\n" . $section . "\n";
    }
}
