<?php
//dataExport.php
// create insert statements for a passed in table

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else
{
 echo '{"errCode":500,"errText":"WMS System is not Configured on this System"}';
 exit;
}
$top=str_replace("/var/www","",$wmsDir);


require_once("{$wmsDir}/include/quoteit.php");
require_once("{$wmsDir}/include/escQuotes.php");
require_once("{$wmsDir}/include/wr_log.php");
require_once("{$wmsDir}/include/db_main.php");

$db=new WMS_DB;

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

if (!isset($table))
{
 echo "Table not set";
 exit;
}

$uFlds=setFldDef($db,$table);
$qFlds=$uFlds;

$upd_flds=setFlds($db,$uFlds);
$sel_flds=setFlds($db,$qFlds);

echo "<pre>";

$SQL=<<<SQL
select {$sel_flds} from {$table}

SQL;
$tdata=$db->gData($SQL);
//print_r($tdata);
if (count($tdata) > 0)
{
 foreach($tdata as $key=>$reqdata)
 {
  $uSQL=addRecord($reqdata,$table,$uFlds);
  echo "{$uSQL};\n";
 } // end foreach tdata
} // end count tdata > 0


function setFldDef($db,$table)
{
 //Get Update table definition
$u=$db->MetaData($table);
$ret=array();
foreach ($u as $key=>$v)
 {
   $qote=0;
   if(preg_match('(CHAR|DATE|TIME|TEXT)', strtoupper($v["Type"])) === 1) { $qote=1;}
   $ret[$v["Field"]]=$qote;
 } // end foreach u
 return $ret;
} // end getFldDef

function setFlds($db,$Flds)
{
 //set update fields and types to find which fields need quotes
 $ret="";
 $comma="";
 foreach ($Flds as $f=>$val)
 {
     if (strlen($ret) > 0) $comma=",";
     $ret.="{$comma}{$f}";
 }
 return $ret;
} // end setFlds


function addRecord($reqdata,$table,$uFlds)
 {
  $rdata="";
  //set update fields and types to find which fields need quotes
  $upd_flds="";
  $comma="";
  foreach ($uFlds as $f=>$val)
  {
      if (strlen($upd_flds) > 0) $comma=",";
      $upd_flds.="{$comma}{$f}";
  }

  $updVals="";
  $comma="";
  foreach($uFlds as $key=>$v)
   {
       if (strlen($updVals) > 0) $comma=",";
       if (isset($reqdata[$key])) $w=$reqdata[$key]; else $w="";
        if ($v > 0)
        { // quote it
         $w=escQuotes($w);
         $w=quoteit($w);
        } // quote it
        else if (trim($w) == "") $w=0;

       $val=$w;
       $updVals.="{$comma}{$val}";
   } // end foreach uFlds
  $SQL=<<<SQL
 insert ignore into {$table} ({$upd_flds})
 values ( {$updVals})

SQL;
  return $SQL;
 } // end addRecord


?>
