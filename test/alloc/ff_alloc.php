<?php

require_once("../../include/db_main.php");
$db=new WMS_DB;

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
// error_reporting(0);

$SQL=<<<SQL
select ms_company,ms_shadow,qty_avail,qty_alloc
from WHSEQTY
where qty_alloc <> 0
 and ms_company = 1
and qty_alloc <> 0
order by ms_shadow

SQL;

$data=$db->gData($SQL);
if (count($data) > 0)
{
 foreach ($data as $key=>$d)
 {
  $nalloc=0;
  $SQL=<<<SQL
 select qtytopick  as unpicked, order_stat
from ITEMPULL,ORDERS
where shadow = {$d["ms_shadow"]}
and ITEMPULL.company = {$d["ms_company"]}
and order_num = ord_num
and order_stat < 5

SQL;
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $unpicked=$db->f("unpicked");
        $nalloc=$nalloc + $unpicked;
        $data[$key]["order_stat"]=$db->f("order_stat");
     }
     $i++;
   } // while i < numrows
  $data[$key]["newAlloc"]=$nalloc;
 } // end foreach data

echo "<pre>";
 foreach ($data as $key=>$d)
 {
  $upd=false;
  $oa=$d["qty_alloc"];
  $na=$d["newAlloc"];
  if ($oa <> $na)
  {
  $SQL=<<<SQL
update WHSEQTY
set qty_alloc = {$na}
where ms_company = {$d["ms_company"]}
and ms_shadow = {$d["ms_shadow"]}

SQL;
  if (isset($fix) and $fix == "Y")
  {
   $rc=$db->Update($SQL);
   echo "shadow: {$d["ms_shadow"]} rc={$rc} Old: {$oa} New: {$na}\n";
  }
  else echo "{$SQL}\n";
  } // end old alloc <> new alloc
 } // end foreach data #2
//print_r($data);

} // end count data
?>
