<?php
foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

require($_SESSION["wms"]["wmsConfig"]);
$thisprogram="cust_list.php";
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/cl_Bluejay.php");
require_once("{$wmsInclude}/db_main.php");
$db=NEW WMS_DB;

$comp=1;

// Delete Multi Primary bins ----------------------------------------------------
$SQL=<<<SQL
select
whs_shadow,
p_l,
part_number,
primary_bin,
whs_code,
qty_avail,
qty_alloc,
count(*) as cnt
from WHSELOC,PARTS, WHSEQTY
where whs_shadow > 0
and whs_code = "P"
and whs_qty > 0
and shadow_number = whs_shadow
and ms_shadow = whs_shadow
and ms_company = {$comp}
group by whs_shadow
having cnt > 1

SQL;

$data=$db->gData($SQL);

echo "<pre>";
if (count($data) > 0)
{
 foreach ($data as $rec=>$d)
 {
  $SQL=<<<SQL
select * from WHSELOC
where whs_shadow={$d["whs_shadow"]}
SQL;
  $tmp=$db->gData($SQL);
  $data[$rec]["Loc"]=$tmp;
// Temp
$SQL=<<<SQL
delete from WHSELOC
where whs_shadow={$d["whs_shadow"]}
and whs_location <> "{$d["primary_bin"]}"

SQL;
echo $SQL;
 } // end foreach data
print_r($data);
} // end count data
// end Delete Multi Primary bins ------------------------------------------------

// check Allocation -------------------------------------------------------------
 $SQL=<<<SQL
select
shadow_number,
p_l,
part_number,
qty_avail,
qty_alloc,
qty_putaway,
qty_overstk,
qty_on_order,
qty_on_vendbo
from WHSEQTY,PARTS
where qty_alloc <> 0
and shadow_number = ms_shadow
and ms_company = {$comp}

SQL;
$data=$db->gData($SQL);
if (count($data) > 0)
{
 foreach ($data as $rec=>$d)
 {
  $alloc=0;
  $SQL=<<<SQL
  select
sum(qtytopick) as alloc
from ITEMPULL,ORDERS

where ITEMPULL.company = {$comp}
and shadow = {$d["shadow_number"]}
and order_num = ord_num
and order_stat in (2,3)

SQL;
  $tmp=$db->gData($SQL);
  $alloc=$tmp[1]["alloc"];
  if ($alloc == null) $alloc=0;
  if ($alloc <> $d["qty_alloc"])
  { // allocation is off
    $data[$rec]["Alloc"]=$alloc;
    // Adjust alloc and put part on count list
    $shadow=$d["shadow_number"];
    $uSQL=array();
    $uSQL[0]=<<<SQL
 update WHSEQTY set qty_alloc = {$alloc}
 where ms_company = {$comp}
 and ms_shadow = {$shadow}
SQL;
// gather the data to insert count record
/*
INV_SCAN
count_num   | 0
count_line  | select max(count_line) as cnt from INV_SCAN where count_num = 0
userId      | 0
whse_loc    | from WHSELOC
bin_type    | from WHSELOC
shadow      | from current $d
qty         | 0
uom         | from WHSELOC
bin_avail   | from WHSELOC
bin_alloc   | from WHSELOC
qty_avail   | from current $d
qty_alloc   | from calced alloc 
line_status | 0
reason      | Allocation out of Sync
*/
    $SQL0=<<<SQL
 select max(count_line) as cnt from INV_SCAN where count_num = 0
SQL;
  $cnt=getOneField($db,$SQL0,"cnt");
    $SQL1=<<<SQL
 select 
whs_location,
whs_code as bin_type,
whs_qty as bin_avail,
whs_uom as uom,
whs_alloc as bin_alloc
from WHSELOC
where  whs_company  = {$comp}
and whs_shadow   = {$shadow}

SQL;
   $tmp=$db->gData($SQL1);
   if (count($tmp) > 0)
   {
    $i=1;
    foreach ($tmp as $IS)
    {
     $cnt++;
     $uSQL[$i]=<<<SQL
 insert into  INV_SCAN
( count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, bin_avail, bin_alloc, qty_avail, qty_alloc, line_status, reason)
values (
0,
{$cnt},
0,
"{$IS["whs_location"]}",
"{$IS["bin_type"]}",
{$shadow},
0,
"{$IS["uom"]}",
{$IS["bin_avail"]},
{$alloc},
{$d["qty_avail"]},
{$alloc},
0,
"Allocation out of Sync"
)
ON DUPLICATE KEY UPDATE line_status = 0

SQL;
     $i++;
     if (count($uSQL) > 0)
     foreach($uSQL as $Sql)
     { 
      $rc=$db->Update($Sql);
     }
    } // end foreach $IS
   } // end count tmp
  } // allocation is off
  else unset($data[$rec]);
 } // end foreach data

print_r($data);
} // end count data
// end check Allocation ---------------------------------------------------------

function getOneField($db,$SQL,$fname)
{
  $ret="";
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $ret=$db->f($fname);
     }
     $i++;
   } // while i < numrows
 return $ret;

} // end getOneField


?>
