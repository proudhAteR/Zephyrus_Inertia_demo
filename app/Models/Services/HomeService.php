<?php

declare(strict_types=1);

namespace App\Models\Services;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;
use Zephyrus\Core\Kernel;

class HomeService
{
    /**
     * @return array<string, mixed>
     */
    public static function page(): array
    {
        $docs = self::docs();

        return [
            'title' => 'Zephyrus x Inertia',
            'message' => 'A server-driven Vue experience hydrated by PHP props.',
            'phpVersion' => PHP_VERSION,
            'features' => self::features(),
            'page' => self::landing(),
            'docs' => $docs,
            'demo' => self::data($docs),
        ];
    }

    /**
     * @param array<string, mixed> $docs
     * @return array<string, mixed>
     */
    public static function data(array $docs): array
    {
        $now = new DateTimeImmutable();
        $requestId = strtoupper(substr(hash('sha256', $now->format('U.u') . PHP_VERSION), 0, 8));

        return [
            'requestId' => "REQ-$requestId",
            'generatedAt' => $now->format(DateTimeInterface::ATOM),
            'environment' => (string) env('APP_ENV'),
            'frameworkVersion' => (new Kernel())->version(),
            'payload' => [
                'component' => 'Home',
                'route' => '/inertia',
                'controller' => 'HomeController::demo',
                'transport' => 'initial data-page payload, then JSON visits',
            ],
            'stats' => [
                ['label' => 'README source', 'value' => $docs['source']],
                ['label' => 'Setup steps', 'value' => (string) count($docs['quickStart'])],
                ['label' => 'Inertia notes', 'value' => (string) count($docs['setupNotes'])],
                ['label' => 'Framework', 'value' => (new Kernel())->version()],
            ],
            'capabilities' => [
                [
                    'id' => 'readme-powered',
                    'number' => '01',
                    'label' => 'README-powered docs',
                    'value' => 'DX copy comes from the project docs',
                    'detail' => 'The page extracts the starter flow from README.md on the server before Vue hydrates.',
                ],
                [
                    'id' => 'partial-reloads',
                    'number' => '02',
                    'label' => 'Partial reloads',
                    'value' => 'Refresh only server evidence',
                    'detail' => 'The refresh button reloads docs, features, demo, and PHP metadata without losing UI state.',
                ],
                [
                    'id' => 'remembered-state',
                    'number' => '03',
                    'label' => 'Remembered state',
                    'value' => 'The docs explorer survives visits',
                    'detail' => 'Selected docs, completed steps, theme, and search are restored through Inertia history state.',
                ],
                [
                    'id' => 'copyable-workflow',
                    'number' => '04',
                    'label' => 'Copyable workflow',
                    'value' => 'Commands are interactive, not static',
                    'detail' => 'The mini docs become a practical setup assistant with copy actions and progress tracking.',
                ],
            ],
            'events' => [
                [
                    'type' => 'server',
                    'label' => 'README.md parsed into structured server props',
                    'time' => 'T+00ms',
                ],
                [
                    'type' => 'bridge',
                    'label' => 'Inertia exposed the docs payload to Vue',
                    'time' => 'T+18ms',
                ],
                [
                    'type' => 'client',
                    'label' => 'Vue mounted command copy, search, and checklist state',
                    'time' => 'T+42ms',
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function features(): array
    {
        return [
            'README.md extracted on the server',
            'Fresh clone steps rendered as Vue docs',
            'Copyable setup commands',
            'Interactive completion checklist',
            'Searchable Inertia setup notes',
            'Partial server reloads with preserved UI state',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function landing(): array
    {
        return [
            'brand' => 'Zephyrus Inertia',
            'defaultTheme' => 'dark',
            'nav' => [
                ['href' => '#features', 'label' => 'Features'],
                ['href' => '#quickstart', 'label' => 'Quick Start'],
                ['href' => '#docs', 'label' => 'Docs'],
            ],
            'hero' => [
                'eyebrow' => '100% open source - PHP 8.5 - Vue + Inertia',
                'heading' => 'Server-driven apps',
                'accent' => 'using modern technologies.',
                'body' => 'Create Zephyrus app using modern frontend technologies like React, Vue or Svelte.',
                'primaryAction' => 'Read the setup',
                'secondaryAction' => 'Learn more',
            ],
            'sections' => [
                'features' => [
                    'eyebrow' => 'Features',
                    'title' => 'Everything you need.',
                    'muted' => 'Nothing you do not.',
                    'body' => 'The route is still PHP. The page behaves like a modern Vue app once Inertia hydrates it.',
                ],
                'quickstart' => [
                    'eyebrow' => 'Quick start',
                    'title' => 'Up and running',
                    'muted' => 'from the README.',
                ],
                'docs' => [
                    'eyebrow' => 'Inertia setup notes',
                    'title' => 'Documentation as product surface.',
                    'body' => 'Search the setup notes, copy commands, and refresh the underlying server props without losing progress.',
                ],
            ],
            'externalDocs' => [
                'title' => 'Go deeper with Inertia.js',
                'body' => 'This demo shows how Zephyrus wires the adapter. The official Inertia docs are the next stop for visits, forms, partial reloads, shared data, and redirects.',
                'href' => 'https://inertiajs.com/',
                'label' => 'Open Inertia.js docs',
            ],
            'agentCredit' => [
                'eyebrow' => 'Built with Codex',
                'title' => 'This whole UI was made by my Codex agent.',
                'body' => 'The direction is heavily inspired by the Zephyrus Leaf project structure page. If you like this style go check the project.',
                'href' => 'https://leaf.ophelios.com/getting-started/project-structure',
                'label' => 'Checkout Leaf project',
            ],
            'loadingMessages' => [
                'idle' => 'Server props idle',
                'loading' => 'Refreshing server props',
                'copied' => 'Copied',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function docs(): array
    {
        [$path, $markdown, $updatedAt] = self::readReadme();
        $prerequisites = self::extractSection($markdown, 'Prerequisites');
        $freshClone = self::extractSection($markdown, 'Fresh Clone Setup');
        $setupNotes = self::extractSection($markdown, 'Inertia Setup Notes');
        $freshCommands = self::codeBlocks($freshClone);

        return [
            'source' => basename($path),
            'updatedAt' => $updatedAt,
            'intro' => self::readmeIntro($markdown),
            'prerequisites' => self::bulletList($prerequisites),
            'quickStart' => [
                [
                    'id' => 'env',
                    'number' => '1',
                    'title' => 'Create the environment file',
                    'body' => 'Start exactly where the README starts: copy the example environment file into place.',
                    'commands' => [
                        self::command(self::requiredCodeBlock($freshCommands, 0, 'Fresh Clone Setup environment command'), 'bash'),
                    ],
                ],
                [
                    'id' => 'dependencies',
                    'number' => '2',
                    'title' => 'Install PHP dependencies',
                    'body' => 'Use Composer locally, or run Composer through the Docker PHP container if that is the cleaner machine setup.',
                    'commands' => [
                        self::command(self::requiredCodeBlock($freshCommands, 1, 'Fresh Clone Setup local Composer command'), 'bash'),
                        self::command(self::requiredCodeBlock($freshCommands, 2, 'Fresh Clone Setup Docker Composer command'), 'bash'),
                    ],
                ],
                [
                    'id' => 'start',
                    'number' => '3',
                    'title' => 'Start the app',
                    'body' => 'Docker starts the PHP app and the Vite service; the Vite service installs and runs the frontend dev server automatically.',
                    'commands' => [
                        self::command(self::requiredCodeBlock($freshCommands, 3, 'Fresh Clone Setup Docker start command'), 'bash'),
                    ],
                ],
                [
                    'id' => 'open',
                    'number' => '4',
                    'title' => 'Open the Inertia route',
                    'body' => 'The route proves that Zephyrus selected the Vue page and hydrated it with PHP props.',
                    'commands' => [
                        self::command(self::requiredCodeBlock($freshCommands, 4, 'Fresh Clone Setup URL'), 'plaintext'),
                    ],
                ],
            ],
            'setupNotes' => self::setupNotes($setupNotes),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private static function readReadme(): array
    {
        $path = dirname(__DIR__, 3) . '/README.md';
        if (!is_file($path)) {
            throw new RuntimeException("README.md was not found at $path");
        }

        $markdown = file_get_contents($path);
        if ($markdown === false || trim($markdown) === '') {
            throw new RuntimeException('README.md could not be read or is empty');
        }

        $updated = filemtime($path);
        if ($updated === false) {
            throw new RuntimeException('README.md modification time could not be read');
        }

        return [$path, $markdown, (new DateTimeImmutable("@$updated"))->format(DateTimeInterface::ATOM)];
    }

    private static function extractSection(string $markdown, string $heading): string
    {
        $pattern = '/^##\s+' . preg_quote($heading, '/') . '\s*$(.*?)(?=^##\s+|\z)/ms';
        if (!preg_match($pattern, $markdown, $matches)) {
            throw new RuntimeException("README.md section not found: $heading");
        }

        return trim($matches[1]);
    }

    /**
     * @return array<int, string>
     */
    private static function codeBlocks(string $markdown): array
    {
        preg_match_all('/```[a-zA-Z0-9_-]*\s*\n(.*?)\n```/s', $markdown, $matches);

        return array_map(static fn (string $block): string => trim($block), $matches[1]);
    }

    /**
     * @return array<int, array{language: string, code: string}>
     */
    private static function fencedCodeBlocks(string $markdown): array
    {
        preg_match_all('/```([a-zA-Z0-9_-]*)\s*\n(.*?)\n```/s', $markdown, $matches, PREG_SET_ORDER);

        return array_map(static fn (array $match): array => [
            'language' => $match[1] === '' ? 'plaintext' : $match[1],
            'code' => trim($match[2]),
        ], $matches);
    }

    /**
     * @return array{value: string, language: string}
     */
    private static function command(string $value, string $language): array
    {
        return [
            'value' => $value,
            'language' => $language,
        ];
    }

    /**
     * @param array<int, string> $blocks
     */
    private static function requiredCodeBlock(array $blocks, int $index, string $label): string
    {
        if (!isset($blocks[$index]) || trim($blocks[$index]) === '') {
            throw new RuntimeException("README.md is missing required code block: $label");
        }

        return $blocks[$index];
    }

    /**
     * @return array<int, string>
     */
    private static function bulletList(string $markdown): array
    {
        preg_match_all('/^\-\s+(.+)$/m', $markdown, $matches);
        if ($matches[1] === []) {
            throw new RuntimeException('README.md prerequisites section does not contain bullet items');
        }

        return array_map([self::class, 'plainText'], $matches[1]);
    }

    private static function readmeIntro(string $markdown): string
    {
        $withoutTitle = preg_replace('/^#\s+.*?\n+/s', '', $markdown, 1);
        if (!is_string($withoutTitle)) {
            throw new RuntimeException('README.md intro could not be parsed');
        }

        $paragraphs = preg_split('/\n\s*\n/', trim($withoutTitle));
        if ($paragraphs === false || !isset($paragraphs[0])) {
            throw new RuntimeException('README.md intro paragraph could not be parsed');
        }

        return self::plainText($paragraphs[0]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function setupNotes(string $markdown): array
    {
        $parts = preg_split('/^###\s+/m', $markdown);
        if ($parts === false || count($parts) < 2) {
            throw new RuntimeException('README.md Inertia setup notes do not contain subsections');
        }

        array_shift($parts);
        $notes = [];

        foreach ($parts as $index => $part) {
            $lines = preg_split('/\R/', trim($part), 2);
            if ($lines === false || !isset($lines[0])) {
                throw new RuntimeException('README.md Inertia setup subsection could not be parsed');
            }

            if (!preg_match('/^\d+\.\s+/', $lines[0])) {
                continue;
            }

            if (!isset($lines[1])) {
                throw new RuntimeException('README.md numbered Inertia setup subsection has no body');
            }

            $heading = self::plainText((string) preg_replace('/^\d+\.\s+/', '', $lines[0]));
            $content = trim($lines[1]);
            $blocks = self::fencedCodeBlocks($content);
            if (!isset($blocks[0])) {
                throw new RuntimeException("README.md is missing required code block: Inertia setup note: $heading");
            }

            $notes[] = [
                'id' => 'setup-' . (count($notes) + 1),
                'number' => (string) (count($notes) + 1),
                'title' => $heading,
                'body' => self::firstParagraph($content),
                'code' => $blocks[0]['code'],
                'language' => $blocks[0]['language'],
            ];
        }

        if ($notes === []) {
            throw new RuntimeException('README.md Inertia setup notes did not produce any numbered notes');
        }

        return $notes;
    }

    private static function firstParagraph(string $markdown): string
    {
        $text = preg_replace('/```.*?```/s', '', $markdown);
        $text = is_string($text) ? preg_replace('/^\-\s+.*$/m', '', $text) : null;
        if (!is_string($text)) {
            throw new RuntimeException('README.md paragraph could not be parsed');
        }

        $paragraphs = preg_split('/\n\s*\n/', trim($text));
        if ($paragraphs === false) {
            throw new RuntimeException('README.md paragraph split failed');
        }

        foreach ($paragraphs as $paragraph) {
            $paragraph = self::plainText($paragraph);
            if ($paragraph !== '') {
                return $paragraph;
            }
        }

        throw new RuntimeException('README.md paragraph not found');
    }

    private static function plainText(string $text): string
    {
        $text = preg_replace('/`([^`]+)`/', '$1', $text);
        $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', is_string($text) ? $text : '');
        $text = preg_replace('/\s+/', ' ', is_string($text) ? $text : '');

        return trim(is_string($text) ? $text : '');
    }
}
