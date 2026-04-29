<?php

require_once("../include/quoteit.php");
require_once("../include/db_main.php");
require_once("../include/wr_log.php");

$db=new WMS_DB;
$db1=new WMS_DB;

$comp=1;
$PL="WIX";
$startRec=1;
$numRows=10;
$rowCount=0;
$order_by="";

echo "<pre>";
//create a Cursor
 //order by p_l,part_seq_num,part_number
$SQL=<<<SQL
 select shadow_number,p_l,part_number,part_desc,part_class
 from PARTS
 where p_l = :PL
 {$order_by}

SQL;
/*
 and ms_shadow = shadow_number
 and ms_company = 1
 and (qty_avail <> 0 or maximum > 0)
*/

$rdata["rowFrom"]=0;
$rdata["rowThru"]=0;
$rdata["rowCount"]=$rowCount;
//Ony can get 1 param to bind on the create cursor function
$params=array(":PL" => "{$PL}");
if ($startRec==0) $startRec=1;

  $sth=$db->create_cursor($SQL,$params);
  if ($sth==true)
  { //SQL ok
   $numrows=0;
   $rec_count=0;
   $rowsReturned=0;
   $i=0;
   while ( $results=$db->curfetch())
   {
    $rec_count++;
    if ($rec_count >= $startRec)
    {
     if ($rdata["rowFrom"] == 0) $rdata["rowFrom"]=$rec_count;
     $rdata["rowData"][$rowsReturned]=$results;
     $tmp=getQTY($db1,$results["shadow_number"],$comp);
     $rdata["rowData"][$rowsReturned]["qty_avail"]=$tmp["qty_avail"];
     $rdata["rowData"][$rowsReturned]["primary_bin"]=$tmp["primary_bin"];
     $rowsReturned++;
     $numrows=$i;
     if ($rowsReturned >= $numRows) break;
    }
    $i++;
   }
   $rdata["rowThru"]=$rec_count;

  // $rdata["rows"]=$rowsReturned;
  } //SQL ok

  if (isset($x)) unset($x);
print_r($rdata);
  //$x=json_encode($rdata);
  echo "PL:{$PL} startRec={$startRec} numRows={$numRows} rowsReturned={$rowsReturned}";
exit;
  echo $x;

function getQTY($db,$shadow,$comp)
{
 $SQL=<<<SQL
 select qty_avail,primary_bin
 from WHSEQTY
 where ms_shadow = {$shadow}
 and ms_company = {$comp}
 and (qty_avail <> 0 or maximum > 0)
SQL;
 
$ret=array();
$ret["qty_avail"]=0;
$ret["primary_bin"]="";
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
        if (!is_numeric($key)) { $ret[$i]["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
 return($ret); 
}
