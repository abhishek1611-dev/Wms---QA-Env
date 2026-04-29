<?php
$wmsDir="..";
$wmsInclude="../include";
$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/setPrimaryBin.php");

echo "<pre>";
$db=new WMS_DB;
$comp=1;



$PL="%";

$SQL=<<<SQL
select shadow_number,ms_company,p_l,part_number,primary_bin,qty_avail,qty_alloc
from PARTS,WHSEQTY,WHSELOC
where p_l like "{$PL}"
and ms_company = {$comp}
and ms_shadow = shadow_number
and qty_avail > 0
and whs_company = ms_company
and whs_shadow = shadow_number
and whs_qty < 1

SQL;

$data=$db->gData($SQL);

$rows=0;
$errors=0;
if (count($data) > 0)
{
 foreach($data as $rec=>$d)
 {
  $shadow=$d["shadow_number"];
  $comp=$d["ms_company"];
  $SQL=<<<SQL
select whs_location, whs_code, whs_qty
from WHSELOC
where whs_company = {$comp}
and whs_shadow = {$shadow}
and whs_qty > 0
order by whs_qty desc
LIMIT 1
SQL;
  $ldata=$db->gData($SQL);
  if (count($ldata) > 0)
  {
   $bin=$ldata[1]["whs_location"];
   if (substr($bin,0,1) == "!") break;
   $rc=setPrimaryBin($db,$comp,$shadow,$bin);
   echo "Updating {$d["p_l"]} {$d["part_number"]} to bin: {$bin} - {$rc["message"]}\n";
   if ($rc["status"] == "success") $rows++;
   else $errors++;
   
// print_r($d);
// print_r($ldata);
// print_r($rc);
// exit;
  }
 else $errors++;
 } // end foreach data
 echo "End of P/L {$PL} - Primary Bin re-assigned: {$rows}  Errors: {$errors}\n";
 exit;
} // end count data > 0
else
{
 echo "There are no parts in P/L {$PL} to re-assign Primary Bin";
 exit;
}
