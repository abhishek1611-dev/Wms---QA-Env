<?php

$wmsDir="..";
$wmsInclude="../include";
$thisprogram=basename($_SERVER["PHP_SELF"]);
require_once("{$wmsInclude}/db_main.php");

$fix=false;
if (isset($_REQUEST["fix"]) and strtoupper($_REQUEST["fix"]) == "Y") $fix=true;

echo "<pre>";
$comp=1;
$db=new WMS_DB;
$db1=new WMS_DB;

// Read all Inventory parts and bins
$SQL=<<<SQL
select 
shadow_number,
p_l,part_number,
qty_avail,qty_alloc
from PARTS,WHSEQTY
where p_l > " "
and ms_shadow = shadow_number
and qty_avail > 0

SQL;
$invData=$db->gData($SQL);

if (count($invData) > 0)
{
 foreach($invData as $key=>$d)
 {
  $SQL=<<<SQL
 select whs_location,
        whs_code,
	whs_qty,
	whs_alloc

 from WHSELOC
 where whs_company = {$comp}
   and whs_shadow = {$d["shadow_number"]}

SQL;

  $tmp=$db->gData($SQL);
  $invData[$key]["BinQty"]=0;
  if (count($tmp) > 0)
  {
   $invData[$key]["WhseLoc"]=$tmp;
   $cqty=0;
   foreach($tmp as $k=>$d1) { $cqty=$cqty + $d1["whs_qty"]; }
   $invData[$key]["BinQty"]=$cqty;
   
  }
 
  if ($invData[$key]["qty_avail"]==$invData[$key]["BinQty"]) unset($invData[$key]);
 } // end foreach invData
} // end count invData > 0
echo "count= " . count($invData) . "\n";
print_r($invData);
