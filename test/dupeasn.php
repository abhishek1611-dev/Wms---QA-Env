<?php

$wmsInclude="../include";
require_once("../include/db_main.php");
$db=new WMS_DB;

$SQL=<<<SQL
SQL;

$wmsInclude="../include";
require_once("../include/db_main.php");
$db=new WMS_DB;

/*
po_status       po_type poi_po_num      shadow  p_l     part_number     count(*)
0       A       1135    854599  DEN     4536044 2
0       A       1145    525380  BEH     D3S4300K        2
0       A       1151    1516284 HPD     355043231       2
0       A       1151    1516285 HPD     355043261       2
0       A       1425    807975  CRP     CHE0505 2
0       A       1425    810207  CRP     TFP0333 2
0       A       1428    810155  CRP     TCH0301 2
*/


$SQL=<<<SQL
select po_status,po_type,poi_po_num,shadow,p_l,part_number,count(*)
from POITEMS,POHEADER
where wms_po_num = poi_po_num
 group by poi_po_num,shadow
having count(*) > 1

SQL;

echo "<pre>";
$pos=array();
$ret=array();
$rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows and $db->Record)
     {
      foreach ($db->Record as $key=>$data)
       {
        if (!is_numeric($key)) { $pos[$i]["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows

 if (count($pos) > 0)
 {
  foreach ($pos as $k=>$p1)
  {
   $po=$p1["poi_po_num"];
   if (isset($items)) unset($items);
   if (isset($del)) unset($del);
   $items=array();
   $del=array();
   $SQL=<<<SQL
select poi_po_num,poi_line_num,shadow,qty_ord,1 as cnt
from POITEMS
where poi_po_num = {$po}

SQL;

     $rc=$db->query($SQL);
     $numrows=$db->num_rows();
     $i=1;
     while ($i <= $numrows)
     {
      $db->next_record();
        if ($numrows)
        {
           $shadow=$db->f("shadow");
           if (isset($items[$shadow]))
           { // already set udate qty ord
             $items[$shadow]["qtyOrd"]=$items[$shadow]["qtyOrd"] + $db->f("qty_ord");
             $items[$shadow]["cnt"]++;
             $del[$i]["poNum"]=$db->f("poi_po_num");
             $del[$i]["lineNum"]=$db->f("poi_line_num");
             $del[$i]["shadow"]=$shadow;
           } // already set udate qty ord
          else
           { // not set, set it
             $items[$shadow]["poNum"]=$db->f("poi_po_num");
             $items[$shadow]["lineNum"]=$db->f("poi_line_num");
             $items[$shadow]["qtyOrd"]=$db->f("qty_ord");
             $items[$shadow]["cnt"]=$db->f("cnt");
           } // not set, set it
        }
        $i++;
      } // while i < numrows
   //print_r($items);
   //print_r($del);
   if (count($items) > 0)
   {
    foreach($items as $key=>$item)
    {
     if ($item["cnt"] > 1)
     {
    $SQL=<<<SQL
 update POITEMS set qty_Ord = {$item["qtyOrd"]}
 where poi_po_num = {$item["poNum"]}
   and poi_line_num = {$item["lineNum"]}
 
SQL;
      $rc=$db->Update($SQL);
      echo "{$SQL}\nrc={$rc}\n";
     } // end cnt > 1
    } 
   }
   if (count($del) > 0)
   {
    foreach($del as $key=>$item)
    {
     $SQL=<<<SQL
delete from POITEMS
 where poi_po_num = {$item["poNum"]}
   and poi_line_num = {$item["lineNum"]}

SQL;
      $rc=$db->Update($SQL);
      echo "{$SQL}\nrc={$rc}\n";
    }
   }
  } // end foreach pos
 } // end count pos
?>

