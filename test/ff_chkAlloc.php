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

// Read all allocated parts and bins
$SQL=<<<SQL
select 
shadow_number,
p_l,part_number,
qty_avail,qty_alloc
from PARTS,WHSEQTY
where p_l > " "
and ms_shadow = shadow_number
and qty_alloc > 0

SQL;
$alloc=$db->gData($SQL);

if (count($alloc) > 0)
{
 foreach($alloc as $key=>$d)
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
  $alloc[$key]["BinAlloc"]=0;
  if (count($tmp) > 0)
  {
   $alloc[$key]["WhseLoc"]=$tmp;
   $cqty=0;
   foreach($tmp as $k=>$d1) { $cqty=$cqty + $d1["whs_alloc"]; }
   $alloc[$key]["BinAlloc"]=$cqty;
   
  }
 
// need to traverse itempull, the items and open orders
$SQL=<<<SQL
select 
ord_num,
line_num,
shadow,
whse_loc,
qtytopick,
qty_picked
 from ITEMPULL 
where shadow = {$d["shadow_number"]}
and qtytopick <> qty_picked

SQL;
  $tmp=$db->gData($SQL);
  if (count($tmp) > 0)
  {
   foreach ($tmp as $k1=>$d2)
   {
    $SQL=<<<SQL
select order_num, order_stat,
qty_ord,
qty_ship,
qty_bo
from ORDERS,ITEMS
where order_num = {$d2["ord_num"]}
  and ord_num = order_num
  and line_num = {$d2["line_num"]}
  and shadow = {$d2["shadow"]}

SQL;
 
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
      $tmp[$k1]["order_stat"]= $db->f("order_stat");
      $tmp[$k1]["qty_ord"]= $db->f("qty_ord");
      $tmp[$k1]["qty_ship"]= $db->f("qty_ship");
      $tmp[$k1]["qty_bo"]= $db->f("qty_bo");
     }
     $i++;
   } // while i < numrows
   $alloc[$key]["ItemPull"]=$tmp;
   }
  }
  // fix if flagged
  $ok=false;
   if ($alloc[$key]["qty_alloc"] == $alloc[$key]["BinAlloc"])
   {
    $ok=true;
    unset($alloc[$key]);
   }
  if ($fix and !$ok and isset($alloc[$key]))
  {
   if ($alloc[$key]["qty_avail"] < 0 
   and $alloc[$key]["qty_alloc"] > 0
   and $alloc[$key]["BinAlloc"] == 0)
   {
    $uSQL=<<<SQL
   update WHSEQTY
 set qty_avail = qty_avail + qty_alloc,
     qty_alloc = 0
 where ms_company = {$comp}
   and ms_shadow = {$d["shadow_number"]}
SQL;
  $rc=$db1->Update($uSQL);
echo "{$uSQL}\n";
   }
  } // end fix
 } // end foreach alloc
} // end count alloc > 0
echo "count= " . count($alloc) . "\n";
print_r($alloc);
