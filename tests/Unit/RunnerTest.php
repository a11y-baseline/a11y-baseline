<?php
namespace A11yBaseline\Tests\Unit;

use A11yBaseline\Fetcher;
use A11yBaseline\FetchResult;
use A11yBaseline\Runner;
use PHPUnit\Framework\TestCase;

final class FakeFetcher implements Fetcher
{
    /** @var array<string,FetchResult> */
    public $pages = [];

    public function fetch(string $url): FetchResult
    {
        return $this->pages[$url] ?? new FetchResult(404, 'text/html', '');
    }
}

final class RunnerTest extends TestCase
{
    public function test_path_strips_scheme_and_host_but_keeps_query(): void
    {
        $this->assertSame('/blog/?p=2', Runner::pathOf('https://example.com/blog/?p=2'));
        $this->assertSame('/', Runner::pathOf('http://localhost:8888'));
    }

    public function test_scans_every_url_and_collects_issues_with_paths(): void
    {
        $f = new FakeFetcher();
        $f->pages['http://site.test/'] = new FetchResult(200, 'text/html; charset=UTF-8', '<html lang="en"><body><img src="a.png"></body></html>');
        $f->pages['http://site.test/about/'] = new FetchResult(200, 'text/html', '<html lang="en"><body><p>ok</p></body></html>');

        $result = (new Runner($f))->run(['http://site.test/', 'http://site.test/about/']);

        $this->assertCount(1, $result->issues);
        $this->assertSame('/', $result->issues[0]->path);
        $this->assertSame(2, $result->scanned);
        $this->assertSame([], $result->errors);
    }

    public function test_non_html_or_failed_responses_are_reported_as_errors_not_issues(): void
    {
        $f = new FakeFetcher();
        $f->pages['http://site.test/feed/'] = new FetchResult(200, 'application/rss+xml', '<rss/>');

        $result = (new Runner($f))->run(['http://site.test/missing/', 'http://site.test/feed/']);

        $this->assertSame([], $result->issues);
        $this->assertSame(0, $result->scanned);
        $this->assertSame([
            'http://site.test/missing/' => 'HTTP 404',
            'http://site.test/feed/' => 'Not HTML (application/rss+xml)',
        ], $result->errors);
    }

    public function test_duplicate_urls_are_scanned_once(): void
    {
        $f = new FakeFetcher();
        $f->pages['http://site.test/'] = new FetchResult(200, 'text/html', '<html lang="en"></html>');
        $this->assertSame(1, (new Runner($f))->run(['http://site.test/', 'http://site.test/'])->scanned);
    }

    public function test_transport_error_message_is_reported_instead_of_http_0(): void
    {
        $f = new FakeFetcher();
        $f->pages['http://site.test/'] = new FetchResult(0, '', '', 'cURL error 7: Failed to connect');
        $result = (new Runner($f))->run(['http://site.test/']);
        $this->assertSame(['http://site.test/' => 'cURL error 7: Failed to connect'], $result->errors);
    }
}
