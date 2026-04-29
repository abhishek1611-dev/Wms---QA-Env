<?php
// 05/05/25 dse add getPObyPart functionality to get the PO to receive

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");

require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/wr_log.php");

if (isset($_REQUEST["po"])) $po=$_REQUEST["po"]; else $po=0;
if (isset($_REQUEST["vend"])) $vend=$_REQUEST["vend"]; else $vend="";

 wr_log("/tmp/checkPO.log","in po={$po} in Vendor={$vend}");
$comp=$wmsDefComp;
$db=new WMS_DB;

$SQL=<<<SQL
select vendor
from POHEADER
where host_po_num = "{$po}"

SQL;
$vendor="NOTFOUND";
 // wr_log("/tmp/checkPO.log","{$SQL}");

  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $vendor=$db->f("vendor");
     }
     $i++;
   } // while i < numrows

$tmp="";
if ($vendor == "NOTFOUND") $tmp=getPObyPart($db,$po);
 //wr_log("/tmp/checkPO.log","tmp={$tmp}");
if ($tmp <> "" and $tmp <> -1)
{
 //wr_log("/tmp/checkPO.log","ScannedPart={$po} Return={$tmp}");
 echo $tmp;
}
else
 {
//header('Content-type: application/json');
 //wr_log("/tmp/checkPO.log","po={$po} Vendor={$vendor}");
echo $vendor;
 }

function getPObyPart($db,$in)
{
 $ret=array();
 $numRows=0;
  $SQL=<<<SQL
select host_po_num, shadow,p_l,part_number,poi_po_num,host_po_num,
qty_ord,qty_recvd,po_status,poi_status, alt_type_code
from ALTERNAT,POITEMS,POHEADER
where alt_part_number = "{$in}"
and shadow = alt_shadow_num
and wms_po_num = poi_po_num
and poi_status < 7

SQL;
 // wr_log("/tmp/checkPO.log","{$SQL}");
 $ret=$db->gData($SQL);
 $numRows=$db->NumRows;
 if ($numRows > 0) return "VSP:{$in}";  else return -1;
 //wr_log("/tmp/checkPO.log","-- VSP:{$in} Return={$ret}");
} // end getPObyPart

?>
