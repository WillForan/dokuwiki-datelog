<?php
/**
 * @group plugin_datelog
 * @group plugins
 */

use dokuwiki\Search\Indexer;

class DateLogSyntaxTest extends DokuWikiTest
{
    private string $FULLLOG_HTML;
    private array $include_dates;
    private array $exclude_dates;

    public function setUp(): void
    {
        $this->pluginsEnabled[] = 'datelog';
        parent::setUp();

        $pages = [
            'datelogtest:old' => "2001-01-01 older entry\n",
            'datelogtest:new' => ""
                . "2002-02-01 \n"                     # no text. excluded
                . "== 2003-01-01 Heading ==\n"        # header exluded
                . "2004-01-01 excluded LOGEXCLUDE\n"  # LOGEXCLUDE excluded
                . "2005-01-01 log message to extract\n"
                . "2005-12-31 another message\n"
                . "Not a log line\n",
            'datelogtest:sub:nested' => "2006-01-02 nested entry\n",
            'datelogtest:noall' => "2009-01-03 restricted entry\n",
            // optional namesapce exclusion
            'nolog:outside' => "2007-01-01 outside namespace\n",
            // hardcoded exclusion
            'wiki:datelogtest:excluded' => "2008-01-01 excluded namespace\n",
        ];

        $indexer = new Indexer();
        foreach ($pages as $id => $text) {
            saveWikiText($id, $text, 'Date Log syntax test');
            $indexer->addPage($id);
        }

        $this->FULLLOG_HTML = $this->renderWikiText('<datelog>');

        $this->include_dates = ['2001-01-01','2005-01-01','2005-12-31','2006-01-02']; # ,'2007-01-01', '2009-01-03'
        $this->exclude_dates = ['2002-02-01','2003-01-01','2004-01-01','2008-01-01'];
    }
    public function testNoNameRestriction(): void
    {
        $include_dates = [...$this->include_dates, '2007-01-01', '2009-01-03'];
        $exclude_dates = $this->exclude_dates;
        foreach ($include_dates as $ymd){ $this->assertStringContainsString   ($ymd, $this->FULLLOG_HTML); }
        foreach ($exclude_dates as $ymd){ $this->assertStringNotContainsString($ymd, $this->FULLLOG_HTML); }
        // ACL not applied (have read acces)
        $this->assertStringContainsString('restricted entry', $this->FULLLOG_HTML);
    }
    public function testNamespace(): void
    {
        $html = $this->renderWikiText('<datelog :datelogtest/>');
        $include_dates = [...$this->include_dates, '2009-01-03'];
        $exclude_dates = [...$this->exclude_dates, '2007-01-01'];
        foreach ($include_dates as $ymd){ $this->assertStringContainsString   ($ymd, $html); }
        foreach ($exclude_dates as $ymd){ $this->assertStringNotContainsString($ymd, $html); }
    }

    public function testLogExclude(): void
    {
        $this->assertStringNotContainsString('LOGEXCLUDE', $this->FULLLOG_HTML);
    }
    public function testLogLinesOnly(): void
    {
        $this->assertStringNotContainsString('Not a log line', $this->FULLLOG_HTML);
    }

    public function testNoAllPageIsNotRead(): void
    {
        global $AUTH_ACL, $USERINFO;

        $_SERVER['REMOTE_USER'] = 'ordinaryuser';
        $USERINFO['grps'] = [];
        $AUTH_ACL = [
            '* @ALL 1',
            'datelogtest:noall @ALL 0',
        ];

        $this->assertSame(AUTH_NONE, auth_quickaclcheck('datelogtest:noall'));
        $html = $this->renderWikiText('<datelog>');
        $include_dates = [...$this->include_dates, '2007-01-01'];
        $exclude_dates = [...$this->exclude_dates, '2009-01-03'];
        foreach ($include_dates as $ymd){ $this->assertStringContainsString   ($ymd, $html); }
        foreach ($exclude_dates as $ymd){ $this->assertStringNotContainsString($ymd, $html); }

        $this->assertStringNotContainsString('restricted entry', $html);
    }

    private function renderWikiText(string $text): string
    {
        $instructions = p_get_instructions($text);
        $info = [];

        return p_render('xhtml', $instructions, $info);
    }
}
