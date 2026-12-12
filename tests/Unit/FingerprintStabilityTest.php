<?php
namespace A11yBaseline\Tests\Unit;

use A11yBaseline\Scanner;
use PHPUnit\Framework\TestCase;

/**
 * WordPress adds values to markup that change without the content changing: asset versions
 * (?ver=) and generated class names that depend on render order or attachment ids.
 * A baseline must not treat such an issue as new.
 */
final class FingerprintStabilityTest extends TestCase
{
    private function fingerprint(string $body): string
    {
        $issues = (new Scanner())->scan('<html lang="en"><body>' . $body . '</body></html>', '/');
        $this->assertCount(1, $issues);
        return $issues[0]->fingerprint();
    }

    public function test_asset_version_query_does_not_change_fingerprint(): void
    {
        $this->assertSame(
            $this->fingerprint('<img src="/wp-content/logo.png?ver=6.7">'),
            $this->fingerprint('<img src="/wp-content/logo.png?ver=6.8.1">')
        );
    }

    public function test_generated_numbered_classes_do_not_change_fingerprint(): void
    {
        $this->assertSame(
            $this->fingerprint('<a class="wp-block-button__link wp-container-core-group-is-layout-3" href="/x"></a>'),
            $this->fingerprint('<a class="wp-block-button__link wp-container-core-group-is-layout-17" href="/x"></a>')
        );
    }

    public function test_meaningful_attributes_still_distinguish_issues(): void
    {
        $this->assertNotSame(
            $this->fingerprint('<img src="/a.png">'),
            $this->fingerprint('<img src="/b.png">')
        );
    }

    public function test_snippet_keeps_stable_classes_for_the_reader(): void
    {
        $issues = (new Scanner())->scan('<html lang="en"><body><a class="btn wp-elements-42" href="/x?ver=1"></a></body></html>', '/');
        $this->assertSame('<a class="btn" href="/x">', $issues[0]->snippet);
    }

    public function test_other_query_parameters_and_fragments_are_kept(): void
    {
        $issues = (new Scanner())->scan('<html lang="en"><body><a href="/?p=2&amp;ver=3#top"></a></body></html>', '/');
        $this->assertSame('<a href="/?p=2#top">', $issues[0]->snippet);
    }
}
