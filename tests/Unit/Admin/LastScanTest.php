<?php
namespace A11yBaseline\Tests\Unit\Admin;

use A11yBaseline\Admin\LastScan;
use A11yBaseline\Baseline;
use A11yBaseline\Issue;
use A11yBaseline\RunResult;
use PHPUnit\Framework\TestCase;

final class LastScanTest extends TestCase
{
    private function run_with(Issue ...$issues): RunResult
    {
        $run          = new RunResult();
        $run->issues  = $issues;
        $run->scanned = 2;
        $run->errors  = ['https://example.test/broken/' => 'HTTP 500'];
        return $run;
    }

    public function test_without_a_baseline_every_issue_is_new(): void
    {
        $a    = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $scan = LastScan::fromRun($this->run_with($a), null, 1700000000);

        $this->assertSame(1, $scan->newCount());
        $this->assertSame(0, $scan->knownCount());
        $this->assertSame(2, $scan->scanned);
        $this->assertSame(['https://example.test/broken/' => 'HTTP 500'], $scan->errors);
        $this->assertSame('img-alt', $scan->newIssues[0]['rule']);
    }

    public function test_baseline_issues_are_known_not_new(): void
    {
        $a        = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $b        = new Issue('link-name', '/about/', '<a href="/x">', 'Link has no name.');
        $baseline = Baseline::fromIssues([$a]);
        $scan     = LastScan::fromRun($this->run_with($a, $b), $baseline, 1700000000);

        $this->assertSame(1, $scan->newCount());
        $this->assertSame(1, $scan->knownCount());
        $this->assertSame('link-name', $scan->newIssues[0]['rule']);
    }

    public function test_accepting_the_scan_gives_a_baseline_that_covers_every_issue(): void
    {
        $a    = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $b    = new Issue('link-name', '/about/', '<a href="/x">', 'Link has no name.');
        $scan = LastScan::fromRun($this->run_with($a, $b), null, 1700000000);

        $baseline = Baseline::fromJson($scan->baselineJson);
        $this->assertSame([], $baseline->newIssues([$a, $b]));
    }

    public function test_accepting_keeps_saved_issues_of_pages_the_scan_did_not_check(): void
    {
        $home    = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $about   = new Issue('link-name', '/about/', '<a href="/x">', 'Link has no name.');
        $contact = new Issue('label', '/contact/', '<input name="q">', 'Form field has no label.');

        // Saved from a scan of three pages; this scan checked only the home page.
        $saved = LastScan::fromRun($this->run_with($home, $about, $contact), null, 1, ['/', '/about/', '/contact/']);
        [$saved_baseline, $saved_paths] = $saved->acceptedBaseline(null, []);
        $scan = LastScan::fromRun($this->run_with($home), $saved_baseline, 2, ['/']);

        [$baseline, $paths] = $scan->acceptedBaseline($saved_baseline, $saved_paths);
        $this->assertSame([], $baseline->newIssues([$home, $about, $contact]));
        $this->assertSame('/about/', $paths[$about->fingerprint()]);
    }

    public function test_accepting_drops_saved_issues_that_were_fixed_on_a_checked_page(): void
    {
        $home  = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $about = new Issue('link-name', '/about/', '<a href="/x">', 'Link has no name.');

        $saved = LastScan::fromRun($this->run_with($home, $about), null, 1, ['/', '/about/']);
        [$saved_baseline, $saved_paths] = $saved->acceptedBaseline(null, []);
        // /about/ was checked again and its issue is gone.
        $scan = LastScan::fromRun($this->run_with($home), $saved_baseline, 2, ['/', '/about/']);

        [$baseline, $paths] = $scan->acceptedBaseline($saved_baseline, $saved_paths);
        $this->assertSame([$about], $baseline->newIssues([$home, $about]));
        $this->assertArrayNotHasKey($about->fingerprint(), $paths);
    }

    public function test_accepting_drops_saved_issues_without_a_known_page(): void
    {
        $home  = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $about = new Issue('link-name', '/about/', '<a href="/x">', 'Link has no name.');

        $saved = Baseline::fromIssues([$home, $about]);
        $scan  = LastScan::fromRun($this->run_with($home), $saved, 2, ['/']);

        [$baseline] = $scan->acceptedBaseline($saved, []);
        $this->assertSame([$about], $baseline->newIssues([$home, $about]));
    }

    public function test_issue_rows_link_to_the_full_page_url(): void
    {
        // A subdirectory install: the path already includes /blog/.
        $a    = new Issue('img-alt', '/blog/about/', '<img src="a.png">', 'Image has no alt attribute.');
        $scan = LastScan::fromRun($this->run_with($a), null, 1, ['/blog/about/'], ['/blog/about/' => 'https://example.test/blog/about/']);

        $this->assertSame('https://example.test/blog/about/', $scan->newIssues[0]['url']);
        $this->assertSame('/blog/about/', $scan->newIssues[0]['path']);
    }

    public function test_issue_rows_without_a_known_url_get_an_empty_url(): void
    {
        $a    = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $scan = LastScan::fromRun($this->run_with($a), null, 1);

        $this->assertSame('', $scan->newIssues[0]['url']);
    }

    public function test_round_trips_through_a_stored_array(): void
    {
        $a    = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $scan = LastScan::fromRun($this->run_with($a), null, 1700000000, ['/'], ['/' => 'https://example.test/']);

        $copy = LastScan::fromArray($scan->toArray());
        $this->assertNotNull($copy);
        $this->assertEquals($scan, $copy);
    }

    /**
     * @dataProvider broken_options
     * @param mixed $value
     */
    public function test_a_missing_or_broken_option_gives_null($value): void
    {
        $this->assertNull(LastScan::fromArray($value));
    }

    /** @return array<string,array{mixed}> */
    public function broken_options(): array
    {
        return [
            'missing'    => [false],
            'string'     => ['nope'],
            'no time'    => [['scanned' => 1]],
            'bad issues' => [['time' => 1, 'scanned' => 1, 'known' => 0, 'errors' => [], 'new' => 'x', 'baseline' => '{}', 'pages' => [], 'paths' => []]],
            'no pages'   => [['time' => 1, 'scanned' => 1, 'known' => 0, 'errors' => [], 'new' => [], 'baseline' => '{}']],
        ];
    }

    public function test_issue_rows_keep_only_the_five_text_fields(): void
    {
        $copy = LastScan::fromArray([
            'time'     => 1,
            'scanned'  => 1,
            'known'    => 0,
            'errors'   => [],
            'baseline' => '{}',
            'pages'    => ['/'],
            'paths'    => [],
            'new'      => [['rule' => 'img-alt', 'path' => '/', 'url' => 'https://example.test/', 'snippet' => '<img>', 'message' => 'm', 'extra' => 'x'], 'junk'],
        ]);
        $this->assertNotNull($copy);
        $this->assertSame([['rule' => 'img-alt', 'path' => '/', 'url' => 'https://example.test/', 'snippet' => '<img>', 'message' => 'm']], $copy->newIssues);
    }
}
