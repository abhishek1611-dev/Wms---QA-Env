<?php
// flagnUpdbatch.php - Flag a bacth done and update and send to host
// 11/15/22 dse initial

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

session_start();

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

require_once("{$wmsDir}/config.php");

$thisprogram="flagnUpdbatch.php";
if (!isset($wmsInclude)) $wmsInclude="{$wmsDir}/include";

require_once("{$wmsInclude}/db_main.php");
require_once("mergeBatchs.php");

$db=new WMS_DB;


echo "<pre>";
$rc=mergeBatchs($db,array(0=>453,1=>454,2=>455));
if ($rc > 0) echo "New batch is $rc\n";
   else   echo "Merge Failed\n";

function xmergeBatchs($db,$batches)
{ 
 // batches is an array of batches to merge
 if (!is_array($batches)) return false;
 $nBatch=0;
 $b="";
 $newbatchs=array();
 foreach ($batches as $k=>$batch)
 {
  if (strlen($b) > 0) $b.=",";
  $b.=$batch;
  $SQL=<<<SQL
select max(line_num) as ml, count(*) as cnt from RCPT_SCAN where batch_num = {$batch}

SQL;
  $rc=loadBCnt($db,$SQL);
  $newbatchs[$batch]=$rc;
 } // end foreach batches

$nBatch=first_key($newbatchs);
$nxtLine=$newbatchs[$nBatch]["ml"] + 1;

 $SQL=<<<SQL
select * from RCPT_SCAN
where batch_num in ({$b})

SQL;
 
$bdata=array();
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
        if (!is_numeric($key)) { $bdata[$i]["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows

 if (isset($rc)) unset($rc);
 if ($nBatch > 0 and count($bdata) > 0)
 {
  foreach ($bdata as $k=>$d)
  {
   if ($d["batch_num"] == $nBatch) continue;
   else
   { // update record to new batch;
    $SQL=<<<SQL
update RCPT_SCAN set batch_num = {$nBatch}, line_num = {$nxtLine}
where batch_num = {$d["batch_num"]} and line_num = {$d["line_num"]}

SQL;
    $rc=$db->Update($SQL);
    $nxtLine++;
   } // update record to new batch;
  } // end foreach $bdata
 } // end nBatch > 0 count bdata > 0
 return $nBatch;
} // end mergeBatches

function xloadBCnt($db,$SQL) // modified for max line as ml
{
  $cnt=array("cnt"=>0,"ml"=>0);
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $cnt["cnt"]=$db->f("cnt");
        $cnt["ml"]=$db->f("ml");
     }
     $i++;
   } // while i < numrows
  return $cnt;
} // end loadBCnt
    function xfirst_key(array $arr) {
        foreach($arr as $key => $unused) {
            return $key;
        }
        return NULL;
    }

