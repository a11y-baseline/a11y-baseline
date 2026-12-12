<?php
namespace A11yBaseline\Tests\Unit;

use A11yBaseline\Scanner;
use PHPUnit\Framework\TestCase;

final class ScannerTest extends TestCase
{
    private function scan(string $body, string $lang = 'en'): array
    {
        $langAttr = $lang === '' ? '' : ' lang="' . $lang . '"';
        $html = "<!DOCTYPE html><html{$langAttr}><head><title>t</title></head><body>{$body}</body></html>";
        return (new Scanner())->scan($html, '/page/');
    }

    private function ruleIds(array $issues): array
    {
        return array_map(static fn ($i) => $i->rule, $issues);
    }

    public function test_clean_page_has_no_issues(): void
    {
        $this->assertSame([], $this->scan('<h1>Hi</h1><img src="a.png" alt="A"><a href="/x">Link</a>'));
    }

    public function test_img_without_alt_is_reported(): void
    {
        $issues = $this->scan('<img src="a.png">');
        $this->assertSame(['img-alt'], $this->ruleIds($issues));
        $this->assertSame('/page/', $issues[0]->path);
        $this->assertStringContainsString('src="a.png"', $issues[0]->snippet);
    }

    public function test_img_with_empty_alt_or_hidden_is_decorative_and_ok(): void
    {
        $this->assertSame([], $this->scan('<img src="a.png" alt=""><img src="b.png" aria-hidden="true"><img src="c.png" role="presentation">'));
    }

    public function test_empty_link_is_reported(): void
    {
        $this->assertSame(['link-name'], $this->ruleIds($this->scan('<a href="/x">  </a>')));
    }

    public function test_link_named_by_aria_label_or_image_alt_is_ok(): void
    {
        $this->assertSame([], $this->scan('<a href="/x" aria-label="Home"></a><a href="/y"><img src="l.png" alt="Logo"></a>'));
    }

    public function test_link_with_only_decorative_image_is_reported(): void
    {
        $this->assertSame(['link-name'], $this->ruleIds($this->scan('<a href="/y"><img src="l.png" alt=""></a>')));
    }

    public function test_empty_button_is_reported(): void
    {
        $this->assertSame(['button-name'], $this->ruleIds($this->scan('<button><svg></svg></button>')));
    }

    public function test_input_button_without_value_is_reported(): void
    {
        $this->assertSame(['button-name'], $this->ruleIds($this->scan('<input type="button">')));
    }

    public function test_submit_input_has_default_name_and_is_ok(): void
    {
        $this->assertSame([], $this->scan('<input type="submit"><button aria-label="Close">x</button>'));
    }

    public function test_unlabelled_form_field_is_reported(): void
    {
        $issues = $this->scan('<input type="text" name="q"><select name="s"></select><textarea name="t"></textarea>');
        $this->assertSame(['form-label', 'form-label', 'form-label'], $this->ruleIds($issues));
    }

    public function test_labelled_form_fields_are_ok(): void
    {
        $this->assertSame([], $this->scan(
            '<label for="q">Search</label><input id="q" type="text">'
            . '<label>Name <input type="text"></label>'
            . '<input type="email" aria-label="Email">'
            . '<input type="hidden" name="h"><input type="submit">'
        ));
    }

    public function test_missing_html_lang_is_reported(): void
    {
        $this->assertSame(['html-lang'], $this->ruleIds($this->scan('<h1>Hi</h1>', '')));
    }

    public function test_skipped_heading_level_is_reported(): void
    {
        $issues = $this->scan('<h1>A</h1><h2>B</h2><h4>C</h4><h2>D</h2><h3>E</h3>');
        $this->assertSame(['heading-order'], $this->ruleIds($issues));
        $this->assertStringContainsString('h4', $issues[0]->snippet);
    }

    public function test_duplicate_id_referenced_by_a_label_or_aria_is_reported(): void
    {
        // axe-core duplicate-id-aria, WCAG 4.1.2: a reference to a non-unique id is ambiguous.
        $issues = $this->scan(
            '<label for="e">Email</label><input id="e" type="email"><span id="e">x</span>'
            . '<button aria-describedby="h">Go</button><p id="h">1</p><p id="h">2</p><p id="h">3</p>'
        );
        $this->assertSame(['duplicate-id', 'duplicate-id', 'duplicate-id'], $this->ruleIds($issues));
    }

    public function test_unreferenced_duplicate_id_is_not_reported(): void
    {
        // WCAG 2.2 removed 4.1.1 Parsing; axe-core deprecated the plain duplicate-id rule.
        $this->assertSame([], $this->scan('<p id="a">1</p><p id="a">2</p>'));
    }

    public function test_iframe_without_title_is_reported(): void
    {
        $this->assertSame(['frame-title'], $this->ruleIds($this->scan('<iframe src="https://e.x"></iframe><iframe src="https://e.y" title="Map"></iframe>')));
    }

    public function test_handles_utf8_and_html5_tags_without_warnings(): void
    {
        $this->assertSame([], $this->scan('<main><section><h1>Salam dünya ə</h1><nav><a href="/">Ana səhifə</a></nav></section></main>', 'az'));
    }

    public function test_rules_can_be_skipped_by_id(): void
    {
        $scanner = new Scanner(Scanner::defaultRules(['heading-order']));
        $issues  = $scanner->scan('<html lang="en"><body><h1>A</h1><h3>B</h3></body></html>', '/');
        $this->assertSame([], $issues);
    }

    public function test_skipping_an_unknown_rule_is_an_error(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('heading-ordr');
        Scanner::defaultRules(['heading-ordr']);
    }

    public function test_img_and_iframe_named_by_aria_labelledby_are_ok(): void
    {
        $this->assertSame([], $this->scan(
            '<p id="cap">Team photo</p><img src="t.jpg" aria-labelledby="cap">'
            . '<p id="map">Office map</p><iframe src="https://e.x" aria-labelledby="map"></iframe>'
        ));
    }

    public function test_text_hidden_with_hidden_attribute_does_not_name_a_link(): void
    {
        $this->assertSame(['link-name'], $this->ruleIds($this->scan('<a href="/x"><span hidden>Home</span></a>')));
    }

    public function test_image_input_without_alt_is_reported(): void
    {
        $this->assertSame(['img-alt'], $this->ruleIds($this->scan('<input type="image" src="go.png"><input type="image" src="ok.png" alt="Search">')));
    }
}
