<?php
require_once("../include/db_main.php");
$db=new WMS_DB;

$order_num = 2;
$comp=1;
 $SQL=<<<SQL
select
count(*) as num_lines
from ITEMPULL, ORDERS
where ord_num = {$order_num}
and order_num = ord_num
and qty_picked < qtytopick
and order_stat < 3
and ITEMPULL.company = {$comp}

SQL;

echo "<pre>";
$d=$db->gData($SQL);
print_r($d);


  $rc=$db->query($SQL);
  $cnt=$db->Row[0]["num_lines"];

echo "Count={$cnt}";
?>
