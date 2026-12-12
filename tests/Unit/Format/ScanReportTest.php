<?php
namespace A11yBaseline\Tests\Unit\Format;

use A11yBaseline\Format\ScanReport;
use A11yBaseline\Issue;
use A11yBaseline\RunResult;
use PHPUnit\Framework\TestCase;

final class ScanReportTest extends TestCase
{
    public function test_it_carries_new_and_known_issues_pages_and_errors(): void
    {
        $known = new Issue('img-alt', '/', '<img src="a.png">', 'No alt');
        $new   = new Issue('link-name', '/about/', '<a href="/x">', 'No name');

        $run          = new RunResult();
        $run->issues  = [$known, $new];
        $run->scanned = 2;
        $run->errors  = ['https://example.test/gone/' => 'HTTP 404'];

        $report = ScanReport::fromRun($run, [$new]);

        $this->assertSame([$new], $report->newIssues);
        $this->assertSame([$known, $new], $report->allIssues);
        $this->assertSame(1, $report->knownCount());
        $this->assertSame(2, $report->pagesScanned);
        $this->assertSame(['https://example.test/gone/' => 'HTTP 404'], $report->errors);
    }

    public function test_without_a_baseline_every_issue_is_new(): void
    {
        $run         = new RunResult();
        $run->issues = [new Issue('img-alt', '/', '<img>', 'm')];
        $run->scanned = 1;

        $report = ScanReport::fromRun($run, $run->issues);
        $this->assertSame(0, $report->knownCount());
    }
}
