<?php
require_once("../include/db_main.php");
$db=new WMS_DB;
//$po=array(0=>1013,1=>1014);
$po=1013;
echo "<pre>";
// to get just the count of open lines do;
$data=poOpenLines($db,$po,1,false);

// to get the detail of open lines do;
//$data=poOpenLines($db,$po,0,false);

// to get the detail of open lines including overages do;
//$data=poOpenLines($db,$po,0,true);

// to get the detail of just overages do;
//$data=poOpenLines($db,$po,2,true);
print_r($data);

function poOpenLines($db,$POs,$rtype=1,$overage=false)
{
 // rtype=0 return data, 1 = return just the count
 if (is_array($POs))
 { // its an array
  $po="in (";
  $comma="";
  $beenHere=false;
  foreach($POs as $p)
  {
   if ($beenHere) $comma=',';
   $po.="{$comma}{$p}";
   $beenHere=true;
  } // end foreach POs
  $po.=")\n";
 } // its an array
 else
 { // not an array
  $po="= {$POs}\n";
 } // not an array

 $SQL=<<<SQL
select poi_po_num,
poi_line_num,
shadow,
p_l,
part_number,
part_desc,
uom,
qty_ord,
qty_recvd,
qty_bo,
qty_cancel,
poi_status,
line_type
from POITEMS
where poi_po_num {$po}
order by poi_po_num,poi_line_num

SQL;
$d=$db->gData($SQL);
$ret=array();
if ($db->NumRows > 0)
{
 foreach ($d as $key=>$data)
 {
  $SQL=<<<SQL
select IFNULL(sum(totalQty),0) as totalQty
from RCPT_SCAN
where po_number {$po}
and shadow = {$data["shadow"]}
and scan_status < 2

SQL;
// po line currently not set in RCPT_SCAN
// and po_line_num = {$data["poi_line_num"]} 
 
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $totalQty=$db->f("totalQty");
     }
     $i++;
   } // while i < numrows

  $open=($data["qty_ord"] - ($totalQty + $data["qty_recvd"]));
  $ok=false;
  if ($open <> 0) $ok=true;
  if (!$overage and $open < 0) $ok=false;
  if ($overage and $rtype == 2 and $open > 0) $ok=false;
  if ($ok)
  {
   $ret[$key]=$d[$key];
   $ret[$key]["totalOpen"]=$open;
  } // end open <> 0
 } // end foreach d

} // end numrows > 0
  if ($rtype == 1) return count($ret);
  else return $ret;
  unset($ret);
} // end poOpenLines
?>
