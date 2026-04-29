<?php
$wmsInclude="../../include";
require_once("{$wmsInclude}/db_main.php");
require_once("/usr1/include/wr_file.php");
$db=new WMS_DB;

// $blankBins=file("/tmp/a0.");
echo "<pre>";
$shadows=array();
$comp=1;

$filename="updblk.sql";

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
select whs_shadow 
from WHSELOC
where whs_location = ""

SQL;

$shadows=$db->gData($SQL);

$parts=array();
$i=0;
foreach($shadows as $s)
{
 $SQL=<<<SQL
select shadow_number,p_l,part_number,qty_avail,qty_alloc,primary_bin
from PARTS,WHSEQTY
where shadow_number = {$s["whs_shadow"]}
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
and whs_shadow = {$s["whs_shadow"]}

SQL;
$b=$db->gData($Sql);
 if (count($b) > 0)
 {
  $qty=0;
  $tBin="";
  foreach($b as $key=>$bin)
  {
   $parts[$i]["Bins"][$key]=$bin;
   $b=trim($bin["whs_location"]);
   if ($bin["whs_qty"] > 0 and $b == "")
   {
    $qty=$qty + $bin["whs_qty"];
   }
   if ($b <> "" and $tBin == "") 
   {
    $tBin=$b;
    $parts[$i]["moveBlank"]=array(0=>"",1=>"",2=>"");
    $parts[$i]["moveBlank"][0]=<<<SQL
update WHSELOC set whs_qty = whs_qty + {$qty}
where whs_shadow = {$bin["whs_shadow"]}
and whs_location = "{$tBin}"

SQL;
    $parts[$i]["moveBlank"][1]=<<<SQL
delete from WHSELOC  
where whs_shadow = {$bin["whs_shadow"]}
and whs_location = ""

SQL;
    $parts[$i]["moveBlank"][2]=<<<SQL
update PARTHIST 
set paud_tloc = "{$tBin}"
where paud_shadow = {$bin["whs_shadow"]} and paud_tloc = ""
and paud_type = "PUT"

SQL;
 
 wr_file($filename,$parts[$i]["moveBlank"][0] . ";");
 wr_file($filename,$parts[$i]["moveBlank"][1] . ";");
 wr_file($filename,$parts[$i]["moveBlank"][2] . ";");
   }
  }
 }
 $i++;
}
 
} // end foreach shadows
print_r($parts);
exit;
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


