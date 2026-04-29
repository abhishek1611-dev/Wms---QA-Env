<?php
$wmsInclude="../include";
require_once("../include/db_main.php");
$db=new WMS_DB;

echo "<pre>";

$data=file("/tmp/g.out");
echo "data";
$row=0;
foreach ($data as $k=>$d)
{
 if ($k > 0)
 {
   $v=explode("\t",$d);
   $shad=$v[0];
   $upc=$v[1];
   $typ=$v[2];
   $pl=$v[3];
   $pn=str_replace("\n","",$v[4]);
   $sql="";
   switch ($typ)
  {
   case -1:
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
 } // k > 0
} // foreach

