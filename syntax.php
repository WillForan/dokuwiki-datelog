<?php
class syntax_plugin_datelog extends DokuWiki_Syntax_Plugin
{
    public function getType()
    {
        // https://www.dokuwiki.org/devel:syntax_plugins#syntax_types
        // substition => "token is replaced"
        return 'substition';
    }

    public function getPType()
    {
        // block => Open paragraphs will be closed before plugin output, the plugin output will not start with a paragraph
        // vs normal (output has no paragraphs) or stack (output wraps other paragraphs)
        return 'block';
    }

    public function getSort()
    {
        // syntax checked between Acronym (240) and Wordblock (250)
        // but dont expect any conflicts with '<datelog>'
        // https://www.dokuwiki.org/devel:parser:getsort_list
        return 245;
    }

    public function connectTo($mode)
    {
        $this->Lexer->addSpecialPattern(
            '<datelog(?:\s+[^>]*)?\s*/?>',
            $mode,
            'plugin_datelog'
        );
    }

    public function handle($match, $state, $pos, Doku_Handler $handler)
    {
        if (preg_match('#^<datelog(?:\s+([^>/]*))?\s*/?>$#i', $match, $matches)) {
            return isset($matches[1]) ? trim($matches[1]) : '';
        }

        return '';
    }

    public function render($mode, Doku_Renderer $renderer, $namespace)
    {
        if ($mode !== 'xhtml') {
            return false;
        }

        $namespace = trim($namespace, ':');

        $indexer = new dokuwiki\Search\MetadataSearch();

        $entries = [];
        foreach ($indexer->getPages() as $pageId) {
            // if we are restricting namespace, make sure this page is in it
            if ($namespace !== '' && strpos($pageId, $namespace . ":") !== 0) {
                continue;
            }

            // hardcoded always excluded namespaces. TODO: make settings variable
            if (preg_match('/^(wiki|playground)(:|$)/', $pageId)) {
                continue;
            }

            // don't leak page data to unauthorized users!
            if (auth_quickaclcheck($pageId) < AUTH_READ) {
                continue;
            }

            // get page
            $text = rawWiki($pageId);
            if (!is_string($text)) {
                continue;
            }

            // Flatten the matching date annotations across pages.
            $entries = array_merge($entries, $this->extract_dates($text, $pageId));
        }

        // put newest date first. assuming recent is most interesting to see
        // multiple dates within a page are now interleaved with dates annotations from other pages
        usort($entries, static function ($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        // TODO: render with a template?
        $renderer->doc .= '<ul>';
        foreach ($entries as $entry) {
            $renderer->doc .= '<li><b>' . hsc($entry['date']) . '</b> &mdash; '
                . '<a href="' . hsc(wl($entry['page'])) . '"><tt>'
                . hsc($entry['page']) . '</tt></a>'
                . ' &mdash; <font color="darkgray" size="small">'
                . hsc($entry['description']) . '</font></li>' . "\n";
        }
        $renderer->doc .= '</ul>';

        return true;
    }

    /* matches yyyy-mm-dd dates and anything that follows
      @param $text string page text to search for dates
      @return $entries array of assoc array ['page','date','description']
    */
    public function extract_dates(string $text, string $pageId): array
    {
        $entries = [];

        // TODO: variable pattern from settings?
        preg_match_all('/(\d{4}-\d{2}-\d{2})(.*)/', $text, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $description = $match[2];

            // empty description not worth including in log
            if (preg_match('/^\W*$/', $description)) { continue; }

            // skip if is a heading (added 20251203)
            // or if has text 'LOGEXCLUDE' (likey in comment like /* LOGEXCLUDE */)
            if (preg_match('/==+\s*$|LOGEXCLUDE/', $description)) {
                continue;
            }

            $entries[] = [
                'page' => $pageId,
                'date' => $match[1],
                'description' => $description,
            ];
        }
        return $entries;
    }
}
