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
        $this->assertSame(0, Report::exitCode([]));
        $this->assertSame(1, Report::exitCode([new Issue('img-alt', '/', '<img>', 'm')]));
    }
}
