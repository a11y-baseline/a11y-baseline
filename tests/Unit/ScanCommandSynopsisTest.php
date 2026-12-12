<?php
namespace A11yBaseline\Tests\Unit;

use A11yBaseline\Cli\ScanCommand;
use PHPUnit\Framework\TestCase;

/**
 * WP-CLI consumes its global parameters before a command sees them, so a command option
 * with the same name is silently ignored. See https://make.wordpress.org/cli/handbook/references/config/
 */
final class ScanCommandSynopsisTest extends TestCase
{
    private const WP_CLI_GLOBALS = [
        'path', 'ssh', 'http', 'url', 'user', 'skip-plugins', 'skip-themes', 'skip-packages',
        'require', 'exec', 'context', 'color', 'no-color', 'debug', 'prompt', 'quiet',
    ];

    /** @return string[] */
    private function optionNames(): array
    {
        $doc = (string) (new \ReflectionMethod(ScanCommand::class, '__invoke'))->getDocComment();
        preg_match_all('/^\s*\*\s*\[--([a-z0-9_-]+)/m', $doc, $m);
        return $m[1];
    }

    public function test_synopsis_declares_options(): void
    {
        $this->assertContains('baseline', $this->optionNames());
    }

    public function test_no_option_shadows_a_wp_cli_global_parameter(): void
    {
        $this->assertSame([], array_values(array_intersect($this->optionNames(), self::WP_CLI_GLOBALS)));
    }

    public function test_single_pages_are_selected_with_page_option(): void
    {
        $this->assertContains('page', $this->optionNames());
    }
}
