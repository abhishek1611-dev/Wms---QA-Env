<?php
$wmsInclude="../../include";
require_once("{$wmsInclude}/db_main.php");
$db=new WMS_DB;

// $blankBins=file("/tmp/a0.");
echo "<pre>";
$shadows=array();
$comp=1;

$i=0;
// foreach($blankBins as $d)
// {
 // $k=explode("|",$d);
 // if (isset($k[1]) and is_numeric(trim($k[1])))
 // {
  // $shadows[$i]=trim($k[1]);
  // $i++;
 // }
// }

$SQL=<<<SQL
select ms_shadow,qty_avail,sum(whs_qty) as twhseqty
from WHSEQTY,WHSELOC
where whs_shadow = ms_shadow
group by ms_shadow
having qty_avail <> sum(whs_qty)

SQL;

$shadows=$db->gData($SQL);

$parts=array();
$i=0;
foreach($shadows as $s)
{
 $SQL=<<<SQL
select shadow_number,p_l,part_number,qty_avail,qty_alloc,primary_bin
from PARTS,WHSEQTY
where shadow_number = {$s["ms_shadow"]}
and ms_shadow = shadow_number
and ms_company = {$comp}
SQL;
$p=$db->gData($SQL);
if (isset($p[1])) 
{
 $parts[$i]=$p[1];
 $Sql=<<<SQL
select * from WHSELOC
where whs_company = {$comp}
and whs_shadow = {$s["ms_shadow"]}

SQL;
$b=$db->gData($Sql);
 if (count($b) > 0)
 {
  foreach($b as $key=>$bin)
  {
   $parts[$i]["Bins"][$key]=$bin;
  }
 }
 $i++;
}
 
} // end foreach shadows
$nparts=array();
if (count($parts) > 0)
{
 foreach($parts as $key=>$p)
 {
  $qty=$p["qty_avail"];
  $alloc=$p["qty_alloc"];
  $cqty=0;
  if (count($p["Bins"]) > 0)
  {
   foreach ($p["Bins"] as $k=>$b)
   {
    $cqty=$cqty + $b["whs_qty"];
   }
  }
  if ($qty == $cqty) unset($parts[$key]);
  else 
  {
   //if (($qty + $alloc) == $cqty) $parts[$key]["wAlloc"]=($cqty - ($qty + $alloc));
   if (($qty + $alloc) == $cqty) unset($parts[$key]);
   else $parts[$key]["misMatch"]=($cqty - $qty);
  }
 } // end foreach parts
} // end parts count > 0
echo "partcount " . count($parts) . "\n";
print_r($parts);


