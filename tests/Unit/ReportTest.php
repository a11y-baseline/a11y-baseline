<?php
namespace A11yBaseline\Tests\Unit;

use A11yBaseline\Issue;
use A11yBaseline\Report;
use PHPUnit\Framework\TestCase;

final class ReportTest extends TestCase
{
    public function test_rows_are_flat_arrays_for_cli_tables(): void
    {
        $rows = Report::rows([new Issue('img-alt', '/', '<img src="a.png">', 'No alt')]);
        $this->assertSame([['rule' => 'img-alt', 'path' => '/', 'snippet' => '<img src="a.png">', 'message' => 'No alt']], $rows);
    }

    public function test_summary_counts_issues_per_rule_sorted(): void
    {
        $issues = [
            new Issue('link-name', '/', '<a>', 'm'),
            new Issue('img-alt', '/', '<img>', 'm'),
            new Issue('img-alt', '/x/', '<img>', 'm'),
        ];
        $this->assertSame(['img-alt' => 2, 'link-name' => 1], Report::countByRule($issues));
    }

    public function test_exit_code_is_1_only_when_there_are_new_issues(): void
    {
        $this->assertSame(Report::EXIT_OK, Report::exitCode([], 3));
        $this->assertSame(Report::EXIT_NEW_ISSUES, Report::exitCode([new Issue('img-alt', '/', '<img>', 'm')], 3));
    }

    public function test_exit_code_is_2_when_no_page_could_be_scanned(): void
    {
        // A site that is unreachable from the CLI (e.g. loopback inside Docker) must not pass CI.
        $this->assertSame(Report::EXIT_ERROR, Report::exitCode([], 0));
    }

    public function test_exit_codes_are_distinct_and_follow_linter_convention(): void
    {
        $this->assertSame([0, 1, 2], [Report::EXIT_OK, Report::EXIT_NEW_ISSUES, Report::EXIT_ERROR]);
    }
}
