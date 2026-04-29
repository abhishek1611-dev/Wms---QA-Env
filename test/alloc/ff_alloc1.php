<?php

require_once("../../include/db_main.php");
$db=new WMS_DB;


foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
// error_reporting(0);

$SQL=<<<SQL
select whs_company,whs_shadow,whs_location,whs_qty,whs_alloc
from WHSELOC
where whs_alloc <> 0
order by whs_shadow

SQL;

$data=$db->gData($SQL);
if (count($data) > 0)
{
 foreach ($data as $key=>$d)
 {
  $nalloc=0;
  $SQL=<<<SQL
-- select sum(qtytopick - qty_picked) as unpicked, order_stat
 select qtytopick  as unpicked, order_stat
from ITEMPULL,ORDERS
where shadow = {$d["whs_shadow"]}
and ITEMPULL.company = {$d["whs_company"]}
and whse_loc = "{$d["whs_location"]}"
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
  $oa=$d["whs_alloc"];
  $na=$d["newAlloc"];
  if ($oa <> $na)
  {
  $SQL=<<<SQL
update WHSELOC
set whs_alloc = {$na}
where whs_company = {$d["whs_company"]}
and whs_shadow = {$d["whs_shadow"]}
and whs_location = "{$d["whs_location"]}"

SQL;
  if (isset($fix) and $fix == "Y")
  {
   $rc=$db->Update($SQL);
   echo "shadow: {$d["whs_shadow"]} Old: {$oa} New: {$na}\n";
  }
  else echo "{$SQL}\n";
  } // end old alloc <> new alloc
 } // end foreach data #2
//print_r($data);

} // end count data
?>
