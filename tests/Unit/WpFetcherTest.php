<?php
// Stand-ins for the WordPress HTTP API. WpFetcher calls these unqualified from its own
// namespace, so PHP resolves them here before looking for the global WordPress functions.
namespace A11yBaseline\WordPress;

final class FakeWpError
{
    /** @var string */
    private $message;

    public function __construct(string $message)
    {
        $this->message = $message;
    }

    public function get_error_message(): string
    {
        return $this->message;
    }
}

function wp_remote_get(string $url, array $args)
{
    return $GLOBALS['a11y_baseline_test_response'];
}

function is_wp_error($thing): bool
{
    return $thing instanceof FakeWpError;
}

function wp_remote_retrieve_response_code($r)
{
    return $r['code'];
}

function wp_remote_retrieve_header($r, string $name)
{
    return $r['type'];
}

function wp_remote_retrieve_body($r)
{
    return $r['body'];
}

namespace A11yBaseline\Tests\Unit;

use A11yBaseline\WordPress\FakeWpError;
use A11yBaseline\WordPress\WpFetcher;
use PHPUnit\Framework\TestCase;

final class WpFetcherTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!defined('A11Y_BASELINE_VERSION')) {
            define('A11Y_BASELINE_VERSION', 'test');
        }
    }

    public function test_successful_response_is_mapped(): void
    {
        $GLOBALS['a11y_baseline_test_response'] = ['code' => 200, 'type' => 'text/html', 'body' => '<p>x</p>'];
        $result = (new WpFetcher())->fetch('http://site.test/');
        $this->assertSame([200, 'text/html', '<p>x</p>', ''], [$result->status, $result->contentType, $result->body, $result->error]);
    }

    public function test_transport_error_keeps_its_message(): void
    {
        $GLOBALS['a11y_baseline_test_response'] = new FakeWpError('cURL error 7: Failed to connect');
        $result = (new WpFetcher())->fetch('http://site.test/');
        $this->assertSame(0, $result->status);
        $this->assertSame('cURL error 7: Failed to connect', $result->error);
    }
}
