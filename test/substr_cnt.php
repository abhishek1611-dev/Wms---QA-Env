<?php

$string="aa|bb||||||";

$string=<<<TEXT
ORD|O|123500|200145|A1|F150|11/21/2022|2|11/21/2022|PO5|1|Y|0|UPS|||N|Special Instr|Ship Inst|
ITM|123500|1|WIX|24006|Fuel Filter|EA|1|1|1|0||1.2||||3|
ITM|123500|2|WIX|24013|Cabin Filter|EA|1|1|1|0||1.2||||3|
ITM|123500|3|WIX|24029|Fuel Filter|EA|1|1|1|0||1.2||||3|
ITM|123500|4|WIX|24071|Coolant Filter|EA|1|1|1|0||1.2||||3|
ORL|123500|

TEXT;
 $f=substr($string,0,3) . "_" . date("mdY") . "_" . microtime() . ".txt";
 $f=str_replace(" ","",$f);
 $f=str_replace("0.","",$f);
$j=substr_count($string,"|");
echo "{$f} --> {$j}";
