<?php

$wmsDir="..";
$wmsInclude="../include";
$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/cl_rf1.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/db_main.php");

echo "<pre>";
// Application Specific Variables -------------------------------------
$comp=1;
$PO=1013;
$db=new WMS_DB;
$db1=new WMS_DB;

// Host PO, pack slip, start date, status, Lines, Ordered, Recvd, Stocked
// once clicked, show batches, 
$SQL=<<<SQL
select distinct 
host_po_num,
po_number,
po_type,
vendor,
DATE_FORMAT(po_date,"%m/%d/%y") as po_date,
num_lines,
DATE_FORMAT(est_deliv_date,"%m/%d/%y") as est_deliv_date,
xdock
from RCPT_SCAN A, RCPT_INWORK B, POHEADER C
where C.company = {$comp}
and A.scan_status < 2
and C.wms_po_num = A.po_number
and B.batch_num = A.batch_num
and B.wms_po_num = A.po_number
group by host_po_num, packing_slip
SQL;

$pos=array();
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
     $pos[$i]["qtyOrderd"]=0;
     $pos[$i]["qtyPrecvd"]=0;
     $pos[$i]["qtyRecvd"]=0;
     $pos[$i]["qtyScand"]=0;
     $pos[$i]["qtyStockd"]=0;
     $pos[$i]["lineCount"]=0;

    $i++;
  } // while i < numrows

$k=0;
if (count($pos) > 0) foreach ($pos as $pkey=>$po)
{
 if (isset($tmp)) unset($tmp);
 $tmp=array();
 $SQL=<<<SQL
select distinct A.batch_num,
scan_status, 
packing_slip,
po_number
from RCPT_SCAN A, RCPT_INWORK B
where scan_status < 2
and po_number = {$po["po_number"]}
and B.batch_num = A.batch_num
and wms_po_num = po_number

SQL;

$rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
   if ($numrows and $db->Record)
   {
    $batch=$db->f("batch_num");
    if (!isset($tmp[$batch]))
    {
      foreach ($db->Record as $key=>$data)
       {
        if (!is_numeric($key)) { $tmp[$batch]["$key"]=$data; }
       }
     }
    $i++;
    } // batch is not set
    // add upd the total ordered, recveived and stocked
    $tmp1=array();
    if (isset($tmp[$batch]["po_number"]))
     {
      $tmp1=sumPO1($db1,$tmp[$batch]["po_number"],$batch);
      foreach ($tmp1 as $fld=>$val)
      {
       $tmp[$batch][$fld]=$val;
       $pos[$pkey][$fld]=$pos[$pkey][$fld] + $val;
      } // end foreach tmp1
     } // end batch and po is set
    $k++;
  } // while i < numrows
 $tmp2=sumPO2($db1,$tmp[$batch]["po_number"]);
 $pos[$pkey]["totalQtyOrd"]=$tmp2["totalOrd"];
 $pos[$pkey]["totalPreRecvd"]=$tmp2["preRecvd"];
 $pos[$pkey]["totalLines"]=$tmp2["totalLines"];
 $pos[$pkey]["NumBatches"]=count($tmp);
 $pos[$pkey]["Batches"]=$tmp;
} // end foreach pos

//print_r($pos);
$x=json_encode($pos,true);
echo $x;
/*
-- open batches
\! echo 'Open_batches_for_po_1013';

;
-- get qty Ordered
\! echo 'Qty_Ordered';
select count(*) as Items, sum(qty_ord) as QtyOrd,
sum(qty_recvd) as prevRecd,
sum(qty_ord - qty_recvd) as Open
from POITEMS
where poi_po_num  = 1013

;
\! echo 'Current_Receivings';
select 
 count(*) as Items,
 sum(scanQty) as QtyScanned,
 sum(totalQty) as QtyRecvd,
sum(qty_stockd) as Stocked
from RCPT_SCAN
where po_number  = 1013
and scan_status < 2

;
\! echo 'Totes_used';
select distinct tote_code 
from RCPT_TOTE A, TOTEHDR B, RCPT_SCAN C
where po_number = 1013
and rcpt_num = batch_num
and B.tote_id = A.tote_id
;
\! echo 'Current Users';
select distinct A.batch_num,user_id,user_action,last_action 
from RCPT_USER A, RCPT_SCAN B
where po_number = 1013
and A.batch_num = B.batch_num
;
*/

function sumPO1($db,$ponum,$batchNum=0)
{
 $where="";
 if ($batchNum > 0) $where=" and batch_num = {$batchNum}\n";
$SQL=<<<SQL
select sum(qty_ord) as qtyOrderd,
       sum(qty_recvd) as qtyPrecvd,
       sum(totalQty) as qtyRecvd,
       sum(scanQty) as qtyScand,
       sum(qty_stockd) as qtyStockd,
       count(*) as lineCount
from POITEMS A,RCPT_SCAN B
where po_number = {$ponum}
{$where} and poi_po_num = po_number
and A.shadow = B.shadow

SQL;
$ret=array();
$ret["qtyOrderd"]=0;
$ret["qtyPrecvd"]=0;
$ret["qtyRecvd"]=0;
$ret["qtyScand"]=0;
$ret["qtyStockd"]=0;
$ret["lineCount"]=0;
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
        if (!is_numeric($key)) { $ret["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
 return($ret);

} // end sumPO1

function sumPO2($db,$ponum)
{ // get total qty ordered from PO lines
 $SQL=<<<SQL
select sum(qty_ord) as totalOrd,
       sum(qty_recvd) as preRecvd,
       count(*) as totalLines
from POITEMS 
where poi_po_num = {$ponum}

SQL;
$ret=array();
$ret["totalOrd"]=0;
$ret["preRecvd"]=0;
$ret["totalLines"]=0;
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
        if (!is_numeric($key)) { $ret["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
 return($ret);


} // end sumPO2
?>
