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

    public function test_round_trips_through_a_stored_array(): void
    {
        $a    = new Issue('img-alt', '/', '<img src="a.png">', 'Image has no alt attribute.');
        $scan = LastScan::fromRun($this->run_with($a), null, 1700000000);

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
            'bad issues' => [['time' => 1, 'scanned' => 1, 'known' => 0, 'errors' => [], 'new' => 'x', 'baseline' => '{}']],
        ];
    }

    public function test_issue_rows_keep_only_the_four_text_fields(): void
    {
        $copy = LastScan::fromArray([
            'time'     => 1,
            'scanned'  => 1,
            'known'    => 0,
            'errors'   => [],
            'baseline' => '{}',
            'new'      => [['rule' => 'img-alt', 'path' => '/', 'snippet' => '<img>', 'message' => 'm', 'extra' => 'x'], 'junk'],
        ]);
        $this->assertNotNull($copy);
        $this->assertSame([['rule' => 'img-alt', 'path' => '/', 'snippet' => '<img>', 'message' => 'm']], $copy->newIssues);
    }
}
