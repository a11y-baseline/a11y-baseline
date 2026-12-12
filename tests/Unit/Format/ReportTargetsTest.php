<?php
namespace A11yBaseline\Tests\Unit\Format;

use A11yBaseline\Format\Formatter;
use A11yBaseline\Format\FormatterRegistry;
use A11yBaseline\Format\ReportTargets;
use A11yBaseline\Format\ScanReport;
use PHPUnit\Framework\TestCase;

final class ReportTargetsTest extends TestCase
{
    private function registry(): FormatterRegistry
    {
        $make = static function (string $id): Formatter {
            return new class($id) implements Formatter {
                private $id;
                public function __construct(string $id) { $this->id = $id; }
                public function id(): string { return $this->id; }
                public function format(ScanReport $report): string { return ''; }
            };
        };
        return new FormatterRegistry([$make('junit'), $make('sarif')]);
    }

    public function test_empty_value_means_no_files(): void
    {
        $this->assertSame([], ReportTargets::parse('', $this->registry()));
        $this->assertSame([], ReportTargets::parse(' , ', $this->registry()));
    }

    public function test_parses_format_and_file_pairs(): void
    {
        $this->assertSame(
            ['junit' => 'build/junit.xml', 'sarif' => 'a11y.sarif', 'json' => 'issues.json'],
            ReportTargets::parse('junit:build/junit.xml, sarif:a11y.sarif,json:issues.json', $this->registry())
        );
    }

    public function test_the_file_may_contain_a_colon(): void
    {
        $this->assertSame(['junit' => 'C:\\ci\\junit.xml'], ReportTargets::parse('junit:C:\\ci\\junit.xml', $this->registry()));
    }

    /** @return array<string,array{0:string,1:string}> */
    public function invalid(): array
    {
        return [
            'no file'        => ['junit', 'Use --report=<format>:<file>, e.g. junit:junit.xml. Got "junit".'],
            'empty file'     => ['junit:', 'Use --report=<format>:<file>, e.g. junit:junit.xml. Got "junit:".'],
            'unknown format' => ['xml:a.xml', 'Unknown report format "xml". Formats that can be written to a file: json, junit, sarif.'],
            'table'          => ['table:a.txt', 'Unknown report format "table". Formats that can be written to a file: json, junit, sarif.'],
            'duplicate'      => ['junit:a.xml,junit:b.xml', 'Report format "junit" is listed twice.'],
        ];
    }

    /** @dataProvider invalid */
    public function test_invalid_values_explain_the_syntax(string $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        ReportTargets::parse($value, $this->registry());
    }
}
