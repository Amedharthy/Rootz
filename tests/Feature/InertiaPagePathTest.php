<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Guards a bug class that is invisible on the machine it is written on.
 *
 * Inertia's packaged default is `resources/js/Pages`; this starter kit uses
 * lowercase `resources/js/pages`. Windows and macOS resolve both to the same
 * directory, so a wrong-case path passes locally and then fails on Linux --
 * in CI, and in the Docker build -- with "Inertia page component file [x]
 * does not exist".
 *
 * Comparing against the name the filesystem actually reports, rather than
 * asking whether the path exists, makes the assertion case-sensitive
 * everywhere.
 */
class InertiaPagePathTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function configuredPagePaths(): array
    {
        return [
            'inertia.page_paths' => ['inertia.page_paths'],
            'inertia.testing.page_paths' => ['inertia.testing.page_paths'],
        ];
    }

    #[DataProvider('configuredPagePaths')]
    public function test_configured_page_paths_match_the_directory_case_on_disk(string $key): void
    {
        $paths = config($key);

        $this->assertNotEmpty($paths, "[{$key}] is not configured.");

        foreach ($paths as $path) {
            $parent = dirname($path);
            $name = basename($path);

            $this->assertDirectoryExists($parent);
            $this->assertContains(
                $name,
                scandir($parent),
                "[{$key}] points at [{$path}], but the directory on disk is not spelled [{$name}]. "
                    .'This resolves anyway on Windows and macOS and then fails on Linux.'
            );
        }
    }
}
