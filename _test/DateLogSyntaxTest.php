<?php

/**
 * @group plugin_datelog
 * @group plugins
 */
class DateLogSyntaxTest extends DokuWikiTest
{
    public function setUp(): void
    {
        $this->pluginsEnabled[] = 'datelog';
        parent::setUp();

        $pages = [
            'datelogtest:old' => "2023-01-01 older entry\n",
            'datelogtest:new' => "2025-01-01 <script>unsafe</script>\n"
                . "2024-02-01 \n"
                . "2024-01-01 == Heading ==\n"
                . "2023-12-01 excluded LOGEXCLUDE\n",
            'datelogtest:sub:nested' => "2024-01-02 nested entry\n",
            'datelogtests:outside' => "2026-01-01 outside namespace\n",
            'wiki:datelogtest:excluded' => "2027-01-01 excluded namespace\n",
        ];

        foreach ($pages as $id => $text) {
            saveWikiText($id, $text, 'Date Log syntax test');
            idx_addPage($id);
        }
    }

    public function testNamespaceSyntaxRendersSortedEscapedEntries(): void
    {
        $html = $this->renderWikiText('<datelog :datelogtest/>');

        $this->assertStringContainsString('2025-01-01', $html);
        $this->assertStringContainsString('2024-01-02', $html);
        $this->assertStringContainsString('2023-01-01', $html);
        $this->assertStringContainsString('&lt;script&gt;unsafe&lt;/script&gt;', $html);

        $this->assertStringNotContainsString('2024-02-01', $html);
        $this->assertStringNotContainsString('2024-01-01', $html);
        $this->assertStringNotContainsString('2023-12-01', $html);
        $this->assertStringNotContainsString('2026-01-01', $html);
        $this->assertStringNotContainsString('2027-01-01', $html);

        $newest = strpos($html, '2025-01-01');
        $nested = strpos($html, '2024-01-02');
        $oldest = strpos($html, '2023-01-01');
        $this->assertLessThan($nested, $newest);
        $this->assertLessThan($oldest, $nested);
    }

    public function testBareSyntaxRendersAllIndexedPages(): void
    {
        $html = $this->renderWikiText('<datelog>');

        $this->assertStringContainsString('2026-01-01', $html);
        $this->assertStringContainsString('2025-01-01', $html);
        $this->assertStringNotContainsString('2027-01-01', $html);
    }

    private function renderWikiText(string $text): string
    {
        $instructions = p_get_instructions($text);
        $info = [];

        return p_render('xhtml', $instructions, $info);
    }
}
