
<?php
$wmsInclude="../include";
require_once("../include/db_main.php");
$db=new WMS_DB;

echo "<pre>";
$SQL=<<<SQL
select alt_shadow_num, alt_part_number, alt_type_code, p_l,part_number
from PARTS, ALTERNAT
where p_l = "AIS"
and alt_shadow_num = shadow_number
and alt_type_code < 0
and alt_part_number like "0%"

SQL;

$data=$db->gData($SQL);
print_r($data);
exit;
$row=0;
foreach ($data as $k=>$d)
{
 if ($k > 0)
 {
$shad=$d["alt_shadow_num"];
$upc=$d["alt_part_number"];
$typ=$d["alt_type_code"];
$pl=$d["p_l"];
$pn=$d["part_number"];
   //$v=explode("\t",$d);
   //$shad=$d[];
   //$upc=$v[1];
   //$typ=$v[2];
   //$pl=$v[3];
   //$pn=str_replace("\n","",$v[4]);
   $sql="";
   switch ($typ)
  {
   case -1:
 if (substr($upc,0,2) == "00")
 {
  $u=substr($upc,2);
  $rc=chkAlt($db,$u);
  if ($rc < 1)
 $sql=<<<SQL
update ALTERNAT set alt_part_number="{$u}" 
where alt_shadow_num = {$shad}
  and alt_part_number = "{$upc}"
  and alt_type_code = {$typ}

SQL;
 }
    break;
   case 9997: // pl part
 $sql=<<<SQL
update ALTERNAT set alt_part_number="{$pl}{$pn}" 
where alt_shadow_num = {$shad}
  and alt_type_code = {$typ}

SQL;
  break;
   case 9998: // part
 $sql=<<<SQL
update ALTERNAT set alt_part_number="{$pn}" 
where alt_shadow_num = {$shad}
  and alt_type_code = {$typ}

SQL;
  break;
   case 9999: // shadow
 $sql=<<<SQL
update ALTERNAT set alt_part_number=".{$shad}" 
where alt_shadow_num = {$shad}
  and alt_type_code = {$typ}

SQL;
  break;
  } // end switch
$rc=0;
  if ($sql <> "") $rc=$db->Update($sql);
echo "{$rc}\n";
// echo $sql;
 } // k > 0
} // foreach

function chkAlt($db,$u)
 {
 $ret=0;
  $SQL=<<<SQL
select count(*) as cnt from ALTERNAT
where alt_part_number = "{$u}"
  and alt_type_code = -1
SQL;
  
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $ret=$db->f("cnt");
     }
     $i++;
   } // while i < numrows
  return $ret;
 }

