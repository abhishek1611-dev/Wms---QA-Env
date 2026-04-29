<?php

$wmsDir="..";
$wmsInclude="../include";
$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");

echo "<pre>";
$db=new WMS_DB;
$outType="JSON";
$comp=1;


   $SQL=<<<SQL
select 
A.batch_num,
B.line_num,
poi_line_num,
scan_status,
po_number,
company,
po_type,
vendor,
host_po_num,
scan_user,
scan_upc,
B.shadow,
p_l,
part_number,
qty_ord,
qty_recvd,
vendor_ship_qty,
scanQty,
totalQty,
qty_stockd,
pack_id,
partUOM,
B.line_type,
timesScanned,
recv_to

from 
RCPT_BATCH A,
RCPT_SCAN B,
POHEADER D,
POITEMS E
where A.batch_num = 156
  and B.batch_num = A.batch_num
  and D.wms_po_num = B.po_number
  and E.poi_po_num = B.po_number
  and E.shadow = B.shadow
  and qty_stockd <> qty_ord
order by A.batch_num, E.poi_line_num
SQL;

// SQL to count open items on PO
$SQL=<<<SQL
select count(*) as cnt
from
RCPT_BATCH A,
RCPT_SCAN B,
POHEADER D,
POITEMS E
where A.batch_num = 156
  and B.batch_num = A.batch_num
  and D.wms_po_num = B.po_number
  and E.poi_po_num = B.po_number
  and E.shadow = B.shadow
  and qty_stockd <> qty_ord

SQL;

$SQL=<<<SQL
select
batch_num,
 DATE_FORMAT(batch_date,"%m/%d/%y") as batch_date
from RCPT_BATCH
where batch_status < 1
 and batch_company = {$comp}
SQL;

   $rdata=$db->gData($SQL);
 if (count($rdata > 0))
 {
  foreach($rdata as $key=>$data)
  {
   $tmp=openOnPo($db,$data["batch_num"]);
   if (isset($tmp["cnt"])) $rdata[$key]["open_lines"]=$tmp["cnt"];
   if (isset($tmp["units"])) $rdata[$key]["open_units"]=$tmp["units"];
  }
 }


echo "<pre>key={$key}";
$key++;
$tmp=openOnPo($db,0,"gc208209a");
   if (isset($tmp["cnt"])) $rdata[$key]["open_lines"]=$tmp["cnt"];
   if (isset($tmp["units"])) $rdata[$key]["open_units"]=$tmp["units"];
$key++;
$tmp=openOnPo($db,0,"99954");
   if (isset($tmp["cnt"])) $rdata[$key]["open_lines"]=$tmp["cnt"];
   if (isset($tmp["units"])) $rdata[$key]["open_units"]=$tmp["units"];
print_r($rdata);
exit;
   if (count($rdata) > 0)
   {
    // break batch by host_po_num, then process each po by itself
    $output="";
    $textData=array();
    $jsonData=array(); 
    $i=1; // line item counter // need to set later
    $trd=array();
    foreach ($rdata as $rec=>$data)
     {
      $PONumber=$data["host_po_num"];
      $trd[$PONumber][$i]=$data;
      $i++;
     }
    // end break batch by host_po_num
    unset($rdata);
    unset($rec);
    unset($data);
    // end break batch by host_po_num
   
   $i=0;
 foreach ($trd as $PO=>$rdata)
 {
  $mn=min(array_keys($rdata));
  $potype=poTypeName($rdata[$mn]["po_type"]);
    if (strtoupper($outType) == "JSON")
     {
      $jsonData[$PO]["RcptBegin"]=array(
       "TransType"=>"{$potype}",
       "RcptNum"=>$PO,
       "Company"=>$rdata[$mn]["company"],
       "Vendor"=>$rdata[$mn]["vendor"]
      );
     }
    else
     { // not json
      $textData[$PO]="RcptBegin|{$potype}|{$PO}|{$rdata[$mn]["company"]}|{$rdata[$mn]["vendor"]}\n";
     } // not json
    $totalRecords=0;
    $totalQty=0;
    $fname="/tmp/testRcpt{$PO}.txt";
    $bfname=$fname;
    $ok=false;
    $k=1;
    while (!$ok)
    {
     if (file_exists($fname))
     {
      $fname="{$bfname}_{$k}";
      $k++;
     }
     else $ok=true;
    } // end not ok
    foreach ($rdata as $rec=>$data)
    {
     $recType="RcptDtl";
     if ($data["batch_status"] > 6) $recType="RcptResend";
     //check detail scan status, update to exporting(1), then exported later(2)
     $lstat=$data["scan_status"];
     if ($data["scan_status"] == 0) $lstat=1;
     if ($lstat <> $data["scan_status"])
     { 
      $rc=updScanStatus($db,$data["batch_num"],$data["line_num"],$lstat);
      $rc=1;
     }
     //if ($lstat > 1) $recType="RcptResend";
     $rc=updPOQty($db,$data);
     $userIdee=getUser($db,$data["scan_user"],true);
     $mdseType=mdseType($data["line_type"]);
     $rcvTo="TOTE";
     if ($data["recv_to"] == "b") $rcvTo="Bin";
     $totalRecords++;
     $totalQty=intval($totalQty) + intval($data["totalQty"]);
     if (strtoupper($outType) == "JSON")
     {
      $jsonData[$PO][$recType][$i]=array(
		"PONumber"=>$data["host_po_num"],
                // "LineNum"=>$data["line_num"],
		"User"=>$userIdee,
		"ScannedUPC"=>$data["scan_upc"],
		"UPCUOM"=>$data["pkgUOM"],
		"PL"=>$data["p_l"],
		"PartNumber"=>$data["part_number"],
		"scanQty"=>$data["scanQty"],
		"totalQty"=>$data["totalQty"],
		"PartUOM"=>$data["partUOM"],
		"MdseType"=>$mdseType,
		"timesScanned"=>$data["timesScanned"],
		"RecvdTo"=>$rcvTo,
		"scannedTo"=>$data["pack_id"]
		);
      $i++;
     } // end json
     else
     { // output text
      $testData[$PO].="{$recType}|{$data["host_po_num"]}|{$data["line_num"]}|{$userIdee}|{$data["scan_upc"]}|{$data["pkgUOM"]}|{$data["p_l"]}|{$data["part_number"]}|{$data["scanQty"]}|{$data["totalQty"]}|{$data["partUOM"]}|{$mdseType}|{$data["timesScanned"]}|{$rcvTo}|{$data["pack_id"]}\n";
     } // output text
      // set dtl scan status to exported(2)
      $rc=updScanStatus($db,$data["batch_num"],$data["line_num"],2);
    } // end foreach rdata
    
   if (strtoupper($outType) == "JSON")
   {
    $jsonData[$PO]["RcptDone"]=array(
       "TransType"=>"{$potype}",
       "RcptNum"=>$PO,
       "totalRecords"=>$totalRecords,
       "totalQty"=>$totalQty
      );
    $textData[$PO]=json_encode($jsonData[$PO]);
   }
   else
   { // not json
     $textData[$PO].="RcptDone|{$potype}|{$data["batch_num"]}|{$totalRecords}|{$totalQty}\n";
   } // not json
  // write file here
 $rc=file_put_contents($fname,$textData[$PO], LOCK_EX);
    // transmit here
echo "{$textData[$PO]}\n";
 $brc=updBatchStatus($db,$batch_num,7); // set status to Export Done
 //update batch_status and PO file
 } // end foreach trd
} // end count rdata > 0
   
function openOnPo($db,$batch,$po="")
{
 $where="A.batch_num = {$batch}";
 if ($po <> "") $where=<<<SQL
host_po_num = "{$po}"
SQL;
 $SQL=<<<SQL
select count(*) as cnt,
  IFNULL(sum(qty_ord - qty_stockd),0) as units
from
RCPT_BATCH A,
RCPT_SCAN B,
POHEADER D,
POITEMS E
where {$where}
  and B.batch_num = A.batch_num
  and D.wms_po_num = B.po_number
  and E.poi_po_num = B.po_number
  and E.shadow = B.shadow
  and qty_stockd <> qty_ord

SQL;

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
        if (!is_numeric($key)) 
         { 
         if ($numrows < 2) $ret[$key]=$data;
           else $ret[$i]["$key"]=$data; 
         }
       }
     }
    $i++;
  } // while i < numrows
 return $ret;
} // end openOnPo
?>
