<?php
/* 
 * sort and enumerates all pages with yyyy-mm-dd date annotations 
 *
 * Uses htmlok plugin wiht 'phpok' config option set
 * 
 * https://lncd.pitt.edu/wiki/doku.php?id=admin:log
 * https://wiki.mrrc.pitt.edu/doku.php?id=it:log
 */

global $conf;
$my_pages   = file($conf['indexdir'] . '/page.idx');
#$my_pages = ["tools:slipstask"];

$log_data = array();
foreach($my_pages as $id => $page) {
  $key = trim($page);
  
  # exclude over some namespaces
  if(preg_match("/^(wiki|playground)/", $key)) { continue; }
  
  # get page
  $fn = wikiFN($key); 
  $text = io_readWikiPage(wikiFN($key, ''), $key, '');
  $url  =  "<a href='?id=$key'><tt>$key</tt></a>";


    
  # prepend if wanted to match only the start of a line
  # \s*[*|-]\s*
  $pattern = '/(\d{4}-\d{2}-\d{2})(.*)/';
  $matches = [];
  $nmatch = preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);
  
  # for debugging. make sure to change $my_pages to a subset or add break somehwere
  # echo "looking at $url w/$nmatch mathces<br><pre>$text</pre><br>\n";
  
  if($nmatch == 0) { continue; }
  foreach ($matches as $match) {
    $log_date = $match[1];
    $log_desc = $match[2];
    
    // skip empty logs
    if(preg_match('/^\W*$/', $log_desc)) { continue; }

    // skip if is a heading, added 20251203
    // or if has text 'LOGEXCLUDE' (likey in comment like /* LOGEXCLUDE */)
    if(preg_match("/==+\s*$|LOGEXCLUDE/", $log_desc)) { continue;}
    
    // create model that we will sort and display below
    array_push($log_data,  
      array("url"  => $url,
            "desc" => $log_desc,
            "date" => $log_date));
  }
}

// sort newest date first
function dsort($a, $b) {
  $a = $a['date']; $b = $b['date'];
  if ($a == $b) {return 0; }
  return ($a < $b) ? 1 : -1;
}
usort($log_data,'dsort');

echo "<ul>";
foreach($log_data as $item){
   // TODO truncate and replace extra with ...
   echo "<li><b>" .
        $item["date"] . 
        "</b> &mdash; " . 
        $item['url'] .
        " &mdash; <font color=darkgray size=small>" . hsc($item['desc']) . "</font></li>\n";
}
echo "</ul>";
?>
