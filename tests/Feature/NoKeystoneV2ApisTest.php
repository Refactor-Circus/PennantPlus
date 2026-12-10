<?php

declare(strict_types=1);

/**
 * Names Keystone 2.x offered and 3.0 dropped (audit, Cortex wiring and the
 * history it served), or that moved to Keen.
 *
 * @return array<int, string>
 */
function keystoneV2Apis(): array
{
    return [
        'Keystone\\Audit\\',
        'Keystone\\Cortex\\',
        'Keystone\\Contracts\\UnauditedActionEvent',
        'ListHistoryTool',
        'withoutHistory(',
        'registerCortex(',
        'loadHistoryRoutes(',
        '->authorizeHistory(',
        'CortexIntegration',
    ];
}

/**
 * Every file of the package's code, tests and docs, relative to its root,
 * this test excepted.
 *
 * @return array<int, string>
 */
function keystoneV2ScannedFiles(): array
{
    $root = dirname(__DIR__, 2);
    $files = ['README.md'];

    foreach (['src', 'config', 'tests', 'workbench', 'resources'] as $directory) {
        if (! is_dir($root.'/'.$directory)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getRealPath() !== __FILE__) {
                $files[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
            }
        }
    }

    sort($files);

    return $files;
}

it('scans the package code, tests and docs', function (): void {
    expect(keystoneV2ScannedFiles())
        ->toContain('README.md')
        ->toContain('src/PennantPlusServiceProvider.php')
        ->toContain('config/pennantplus.php')
        ->toContain('tests/Feature/HistoryTest.php')
        ->not->toContain('tests/Feature/NoKeystoneV2ApisTest.php');
});

it('names no keystone 2.x api', function (): void {
    $root = dirname(__DIR__, 2);
    $offenders = [];

    foreach (keystoneV2ScannedFiles() as $file) {
        $contents = (string) file_get_contents($root.'/'.$file);

        foreach (keystoneV2Apis() as $api) {
            if (str_contains($contents, $api)) {
                $offenders[] = $file.': '.$api;
            }
        }
    }

    expect($offenders)->toBe([]);
});
