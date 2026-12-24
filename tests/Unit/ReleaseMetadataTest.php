<?php
namespace A11yBaseline\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The plugin header, the version constant and readme.txt must agree before a wordpress.org release.
 * See https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/
 */
final class ReleaseMetadataTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    private function main(): string
    {
        return (string) file_get_contents(self::ROOT . '/a11y-baseline.php');
    }

    private function readme(): string
    {
        return (string) file_get_contents(self::ROOT . '/readme.txt');
    }

    private function header(string $text, string $name): string
    {
        $this->assertSame(1, preg_match('/^[\s*]*' . preg_quote($name, '/') . ':\s*(.+)$/mi', $text, $m), "Missing header $name");
        return trim($m[1]);
    }

    public function test_versions_agree(): void
    {
        $version = $this->header($this->main(), 'Version');
        $this->assertSame(1, preg_match("/define\(\s*'A11Y_BASELINE_VERSION',\s*'([^']+)'/", $this->main(), $m));
        $this->assertSame($version, $m[1], 'A11Y_BASELINE_VERSION');
        $this->assertSame($version, $this->header($this->readme(), 'Stable tag'), 'readme Stable tag');
    }

    public function test_released_code_has_a_changelog_entry_and_no_unreleased_section(): void
    {
        $version = $this->header($this->main(), 'Version');
        $this->assertStringContainsString("= $version =", $this->readme());
        $this->assertStringNotContainsString('= Unreleased =', $this->readme());
    }

    public function test_since_tags_are_not_newer_than_the_version(): void
    {
        $version = $this->header($this->main(), 'Version');
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/src')) as $file) {
            if (!$file->isFile()) {
                continue;
            }
            preg_match_all('/@since\s+([0-9.]+)/', (string) file_get_contents($file->getPathname()), $m);
            foreach ($m[1] as $since) {
                $this->assertTrue(version_compare($since, $version, '<='), "{$file->getFilename()}: @since $since > $version");
            }
        }
    }

    public function test_requirements_agree(): void
    {
        foreach (['Requires at least', 'Requires PHP'] as $name) {
            $this->assertSame($this->header($this->main(), $name), $this->header($this->readme(), $name), $name);
        }
    }

    public function test_license_is_gpl_compatible(): void
    {
        $this->assertSame('GPLv2 or later', $this->header($this->readme(), 'License'));
        $this->assertSame('GPL-2.0-or-later', $this->header($this->main(), 'License'));
    }

    public function test_readme_short_description_fits_150_characters(): void
    {
        $parts = preg_split('/\R\R/', $this->readme());
        $this->assertNotFalse($parts);
        $this->assertLessThanOrEqual(150, mb_strlen(trim($parts[2])), $parts[2]);
    }

    public function test_readme_has_at_most_five_tags(): void
    {
        $this->assertLessThanOrEqual(5, count(explode(',', $this->header($this->readme(), 'Tags'))));
    }

    public function test_links_point_to_the_a11y_baseline_organization(): void
    {
        $this->assertSame('https://github.com/a11y-baseline/a11y-baseline', $this->header($this->main(), 'Plugin URI'));
    }

    /**
     * wordpress.org reviewers ask that no plugin file runs when it is requested directly.
     */
    public function test_every_php_file_stops_when_loaded_outside_wordpress(): void
    {
        $guard = "/^if \( ! defined\( 'ABSPATH' \) \) \{\R\texit;\R\}$/m";
        $files = array(self::ROOT . '/a11y-baseline.php');
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/src')) as $file) {
            if ($file->isFile() && 'php' === $file->getExtension()) {
                $files[] = $file->getPathname();
            }
        }
        $missing = array();
        foreach ($files as $path) {
            if (1 !== preg_match($guard, (string) file_get_contents($path))) {
                $missing[] = substr($path, strlen(self::ROOT) + 1);
            }
        }
        sort($missing);
        $this->assertSame(array(), $missing, 'Files without the ABSPATH guard');
    }
}
