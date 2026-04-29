<?php
/* chg_bin.php  -- function to change all bins in an order where the part is no linger in the allocated bin

 03/16/26 dse initial


chkOrder($db,$comp,$order) -- returns all records and their new bin that need to be moved for an order

chkShadowInv($db,$comp,$oldLoc,$qty) -- returns new location for a shadow# and qty
*/

function chg_bin($db,$comp,$order)
{
 $rc="";
 $comma="";
 $data=chkOrder($db,$comp,$order);
 if (count($data) > 0)
 {
  foreach($data as $key=>$d)
  {
   $rc.=$comma;
   $rc=updChgBin($db,$d["ord_num"],$d["shadow"],$d["whse_loc"],$d["whs_location"]);
   $comma=",";
  } // end foreach data
 } // end count data
} // end function chg_bin

// find a bin with at qty to fill the order
function chkShadowInv($db,$comp,$oldLoc,$qty)
{
 $newLoc="";
 $SQL=<<<SQL
 select
whs_location
from WHSELOC
where whs_shadow = {$shadow}
and whs_company = {$comp}
and whs_location <> "{$oldLoc}"
and whs_qty >= $qty
order by whs_code desc, whs_location

SQL;

  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $newLoc=$db->f("whs_location");
        break; 
     }
     $i++;
   } // while i < numrows
  return $newLoc;

} // end getInv

// update ITEMS and ITEMPULL records
function updChgBin($db,$ordNum,$shadow,$oldLoc,$newLoc)
{
 $updTables=array(0=>"ITEMPULL",1=>"ITEMS");

 $baseSQL=<<<SQL
update Table
set whse_loc = "newLoc"
where ord_num = ordNum
and shadow = shadow
and whse_loc = "oldLoc"

SQL;
 $rc=0;
 foreach ($updTables as $Table)
 {
  $SQL=str_replace("Table",$Table,$baseSQL);
  $SQL=str_replace("newLoc",$newLoc,$SQL);
  $SQL=str_replace("ordNum",$ordNum,$SQL);
  $SQL=str_replace("shadow",$shadow,$SQL);
  $SQL=str_replace("oldLoc",$oldLoc,$SQL);
//  echo "{$SQL}\n";
  $rc=$db->Update($SQL);
 } // end foreach updTables
 return $rc;
} // end picChgBin

function chkOrder($db,$comp,$order)
{
 $SQL=<<<SQL
select
ord_num,
line_num,pull_num,shadow,
qtytopick,
whse_loc,
IFNULL(C.whs_qty,0) as old_qty,
 B.whs_company,
B.whs_location,
B.whs_qty

from ITEMPULL A
LEFT JOIN WHSELOC B ON B.whs_company = A.company and B.whs_shadow = A.shadow and B.whs_qty >= A.qtytopick
LEFT JOIN WHSELOC C ON C.whs_company = A.company and C.whs_shadow = A.shadow and C.whs_qty < A.qtytopick
where company = {$comp}
and ord_num = {$order}
and qty_picked < qtytopick

SQL;
 $data=$db->gData($SQL);
 return $data;
}
?>
