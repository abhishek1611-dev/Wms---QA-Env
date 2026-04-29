<?php

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");

$thisprogram=basename($_SERVER["PHP_SELF"]);
$RESTSRV="http://{$wmsIp}{$wmsServer}/nWMS2ERP.php";

echo "<pre>";
$db=new WMS_DB;
$comp=1;

$countNum=125;

echo "<pre>";
$SQL=<<<SQL
select 
company,
create_date,
count_status,
count_type
from INV_BATCH
where count_num = {$countNum}

SQL;

  $req=array();
  $req["action"]="invAdj";
  $req["reasonCode"]="PHY";
  $req["reasonText"]="Physical Count";
  $req["invType"]="Physical";
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
      $comp=$db->f("company");
      $req["comp"]=$comp;
      $countStatus=$db->f("count_status");
      $countType=$db->f("count_type");
      if ($countType == 1)
      {
       $req["reasonCode"]="CYC";
       $req["reasonText"]="Cycle Count";
       $req["invType"]="Cycle";
      }
     }
     $i++;
   } // while i < numrows

$SQL=<<<SQL
select
userId,
shadow,
p_l as pl,
part_number as partNumber,
whse_loc as Bin,
qty as Qty,
unit_of_measure as uom,
0 as invCode,
PARTS.cost as mdse,
PARTS.core,
0 as qtyCore,
0 as qtyDef,
whs_code as binType,
(bin_avail + bin_alloc) as oldQty,
qty as newQty,
primary_bin as primaryBin,
count_num,
count_line,
line_status

 from INV_SCAN A, PARTS, WHSELOC, WHSEQTY

 where count_num = {$countNum}
 and line_status = 0
 and shadow_number = shadow
 and whs_shadow = shadow
 and whs_company = {$comp}
 and whs_location = whse_loc
 and ms_shadow = shadow
 and ms_company = {$comp}

SQL;
//echo $SQL;
$data=$db->gData($SQL);

$ndata=array();
$i=0;
foreach ($data as $key=>$d)
{
 $diff=($d["Qty"] - $d["oldQty"]);
 //if ($d["Qty"] <> ($d["oldQty"]) )
 if ($diff <> 0)
  {
   $ndata[$i]=$data[$key];
   $ndata[$i]["Qty"]=$diff;
   $i++;
  }
}

$req["Parts"]=$ndata;
print_r($req);

echo $RESTSRV;
echo print_r($req);
//$aa=json_encode($req);
//echo $aa;
//exit;
   $rc=restSrv($RESTSRV,$req);
echo $rc;
   $ord1=(json_decode($rc,true));
print_r($ord1);
if (isset($ord1["Data"])) print_r(json_decode($ord1["Data"],true)); // dumps array
exit;


