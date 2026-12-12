<?php
namespace A11yBaseline\Tests\Unit\Format;

use A11yBaseline\Format\Formatter;
use A11yBaseline\Format\FormatterRegistry;
use A11yBaseline\Format\ScanReport;
use PHPUnit\Framework\TestCase;

final class FormatterRegistryTest extends TestCase
{
    private function formatter(string $id): Formatter
    {
        return new class($id) implements Formatter {
            private $id;
            public function __construct(string $id) { $this->id = $id; }
            public function id(): string { return $this->id; }
            public function format(ScanReport $report): string { return $this->id . ':' . count($report->newIssues); }
        };
    }

    public function test_built_in_formats_are_always_available(): void
    {
        $registry = new FormatterRegistry([]);
        $this->assertSame(['table', 'json', 'count'], $registry->ids());
        $this->assertTrue($registry->isBuiltIn('json'));
        $this->assertNull($registry->get('json'), 'Built-in formats are rendered by the CLI, not by a Formatter.');
    }

    public function test_registered_formatters_are_found_by_id(): void
    {
        $sarif    = $this->formatter('sarif');
        $registry = new FormatterRegistry([$sarif, $this->formatter('junit')]);

        $this->assertSame(['table', 'json', 'count', 'junit', 'sarif'], $registry->ids());
        $this->assertSame($sarif, $registry->get('sarif'));
        $this->assertFalse($registry->isBuiltIn('sarif'));
        $this->assertTrue($registry->has('sarif'));
        $this->assertFalse($registry->has('xml'));
        $this->assertSame([], $registry->rejected());
    }

    public function test_array_keys_from_the_filter_do_not_matter(): void
    {
        $registry = new FormatterRegistry(['whatever' => $this->formatter('sarif')]);
        $this->assertTrue($registry->has('sarif'));
        $this->assertFalse($registry->has('whatever'));
    }

    public function test_a_formatter_cannot_replace_a_built_in_format(): void
    {
        $registry = new FormatterRegistry([$this->formatter('json')]);
        $this->assertNull($registry->get('json'));
        $this->assertSame(['Format "json" is built in and cannot be replaced.'], $registry->rejected());
    }

    public function test_values_that_are_not_formatters_are_rejected(): void
    {
        $registry = new FormatterRegistry(['sarif' => 'not a formatter', 'x' => new \stdClass()]);
        $this->assertSame(['table', 'json', 'count'], $registry->ids());
        $this->assertSame(
            [
                'Ignored formatter "sarif": it does not implement A11yBaseline\Format\Formatter.',
                'Ignored formatter "x": it does not implement A11yBaseline\Format\Formatter.',
            ],
            $registry->rejected()
        );
    }

    public function test_ids_must_be_usable_on_the_command_line(): void
    {
        $registry = new FormatterRegistry([$this->formatter('My Format'), $this->formatter('')]);
        $this->assertSame(['table', 'json', 'count'], $registry->ids());
        $this->assertCount(2, $registry->rejected());
        $this->assertStringContainsString('lowercase letters, digits and hyphens', $registry->rejected()[0]);
    }

    public function test_a_duplicate_id_keeps_the_first_formatter(): void
    {
        $first    = $this->formatter('sarif');
        $registry = new FormatterRegistry([$first, $this->formatter('sarif')]);
        $this->assertSame($first, $registry->get('sarif'));
        $this->assertSame(['Format "sarif" is already registered.'], $registry->rejected());
    }
}
