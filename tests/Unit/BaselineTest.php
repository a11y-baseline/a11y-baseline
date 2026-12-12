<?php
namespace A11yBaseline\Tests\Unit;

use A11yBaseline\Baseline;
use A11yBaseline\Issue;
use PHPUnit\Framework\TestCase;

final class BaselineTest extends TestCase
{
    private function issue(string $rule, string $path = '/', string $snippet = '<img src="a.png">'): Issue
    {
        return new Issue($rule, $path, $snippet, 'msg');
    }

    public function test_fingerprint_is_stable_and_ignores_whitespace(): void
    {
        $a = $this->issue('img-alt', '/', '<img   src="a.png">');
        $b = $this->issue('img-alt', '/', "<img\nsrc=\"a.png\">");
        $this->assertSame($a->fingerprint(), $b->fingerprint());
        $this->assertNotSame($a->fingerprint(), $this->issue('img-alt', '/other/')->fingerprint());
    }

    public function test_all_issues_are_new_without_baseline(): void
    {
        $issues = [$this->issue('img-alt'), $this->issue('link-name')];
        $this->assertSame($issues, (new Baseline([]))->newIssues($issues));
    }

    public function test_known_issues_are_filtered_out(): void
    {
        $known = $this->issue('img-alt');
        $fresh = $this->issue('link-name', '/', '<a href="/x">');
        $baseline = Baseline::fromIssues([$known]);
        $this->assertSame([$fresh], $baseline->newIssues([$known, $fresh]));
    }

    public function test_extra_occurrences_of_a_known_issue_count_as_new(): void
    {
        $baseline = Baseline::fromIssues([$this->issue('img-alt')]);
        $new = $baseline->newIssues([$this->issue('img-alt'), $this->issue('img-alt')]);
        $this->assertCount(1, $new);
    }

    public function test_round_trips_through_json(): void
    {
        $baseline = Baseline::fromIssues([$this->issue('img-alt'), $this->issue('img-alt')]);
        $restored = Baseline::fromJson($baseline->toJson());
        $this->assertSame([], $restored->newIssues([$this->issue('img-alt'), $this->issue('img-alt')]));
        $this->assertStringContainsString('"version": 1', $baseline->toJson());
    }

    public function test_invalid_json_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Baseline::fromJson('{not json');
    }
}
