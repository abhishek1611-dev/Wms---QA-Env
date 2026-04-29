<?php
// flagnUpdbatch.php - Flag a bacth done and update and send to host
// 11/15/22 dse initial

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(E_ALL);

session_start();

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

require_once("{$wmsDir}/config.php");

$thisprogram="flagnUpdbatch.php";
if (!isset($wmsInclude)) $wmsInclude="{$wmsDir}/include";

require_once("{$wmsInclude}/db_main.php");
// require_once("mergeBatchs.php");

$db=new WMS_DB;


echo "<pre>";
$doit=true;
$rc=mergeBatchs($db,array(0=>567,1=>575,2=>576));
if ($rc > 0) echo "New batch is $rc\n";
   else   echo "Merge Failed\n";


/*  mergeBatchs.php 

	merge an array of batches of RCPT_SCAN to one batch
	Find the largest batch, then adds all other batches to it

 TODO;
  update RCPT_BATCH status of merged batchs to 9
 
  possible enhance to only move parts from a specific PO number
  the also move RCPT_INWORK to new batch if needed

*/
function mergeBatchs($db,$batches)
{ 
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
//echo "<pre> next={$nxtLine}\n";
//print_r($newbatchs);
//exit;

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

 // pre scan of data to combine by shadow#
 if ($nBatch > 0 and count($bdata) > 0)
 {
  $wdata=array();
  $del=array();
  $upd=array();
  foreach ($bdata as $k=>$d)
  {
   $shadow=$d["shadow"];
   if (!isset($wdata[$shadow]))
   { // add new to array
    $wdata[$shadow]=$d;
    $ob=$d["batch_num"];
    if ($ob <> $nBatch) 
    {
     $upd[$shadow]["oldBatch"]=$ob;
     $upd[$shadow]["oldLine"]=$d["line_num"];
     $upd[$shadow]["newBatch"]=$nBatch;
     $upd[$shadow]["newLine"]=$nxtLine;
     $nxtLine++;
    }
   } // add new to array
   else 
   { // combine with existing
     $oc=$wdata[$shadow]["pack_id"];
     if (strcmp($oc,$d["pack_id"])) $wdata[$shadow]["pack_id"].=";{$d["pack_id"]}";
     $wdata[$shadow]["scanQty"]= $wdata[$shadow]["scanQty"] + $d["scanQty"];
     $wdata[$shadow]["totalQty"]= $wdata[$shadow]["totalQty"] + $d["totalQty"];
     $wdata[$shadow]["timesScanned"]= $wdata[$shadow]["timesScanned"] + $d["timesScanned"];
     $wdata[$shadow]["qty_stockd"]= $wdata[$shadow]["qty_stockd"] + $d["qty_stockd"];
     $del[$k]["shadow"]=$shadow;
     $del[$k]["batch"]=$d["batch_num"];
     $del[$k]["line"]=$d["line_num"];
     $j1=$wdata[$shadow]["batch_num"];
     $j2=$wdata[$shadow]["line_num"];
     $upd[$shadow]["batch"]=$j1;
     $upd[$shadow]["line"]=$j2;
   } // combine with existing
  } // end foreach bdata
 // renumber the wdata array
  $i=1;
  foreach ($wdata as $k=>$d)
  {
   $wdata[$i]=$wdata[$k];
   unset($wdata[$k]);
   $i++;
  } // end foreach bdata $2
  if (count($wdata))
  {
   $bdata=$wdata;
   unset($wdata);
  }
 } // end nbatch and count bdata

echo "<pre>";
//Delete the old 
 foreach ($del as $k=>$d)
  {
   $SQL=<<<SQL
delete from RCPT_SCAN 
where batch_num = {$d["batch"]}
and line_num = {$d["line"]}
and shadow = {$d["shadow"]}

SQL;
     $rc=$db->Update($SQL);
echo "rc={$rc} --> {$SQL}\n";
  }
// update the rest
 foreach ($bdata as $k=>$d)
 {
  $shadow=$d["shadow"];
  if (isset($upd[$shadow]))
  {
   if (isset($upd[$shadow]["oldBatch"]))
   { // change the batch and line
    $SQL=<<<SQL
update RCPT_SCAN
set batch_num = {$upd[$shadow]["newBatch"]},
    line_num = {$upd[$shadow]["newLine"]}
where batch_num = {$upd[$shadow]["oldBatch"]}
  and line_num = {$upd[$shadow]["oldLine"]}

SQL;
     $rc=$db->Update($SQL);
echo "rc={$rc} --> {$SQL}\n";
   } // change the batch and line
   else 
   { // just update the record
    $SQL=<<<SQL
update RCPT_SCAN
set pack_id = "{$d["pack_id"]}",
scanQty = {$d["scanQty"]},
totalQty = {$d["totalQty"]},
timesScanned = {$d["timesScanned"]},
qty_stockd = {$d["qty_stockd"]}
where batch_num = {$d["batch_num"]}
and line_num = {$d["line_num"]}

SQL;
     $rc=$db->Update($SQL);
echo "rc={$rc} --> {$SQL}\n";
   } // just update the record
  } // end shadow is set
 } // end foreach bdata

echo "<pre>del ";
print_r($del);
echo "\nupd ";
print_r($upd);
print_r($bdata);
exit;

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
echo "{$SQL}\n";
    // $rc=$db->Update($SQL);
    $nxtLine++;
   } // update record to new batch;
  } // end foreach $bdata
 } // end nBatch > 0 count bdata > 0
 return $nBatch;
} // end mergeBatches

// if (!function_exists('loadBCnt'))
// {
function loadBCnt($db,$SQL) // modified for max line as ml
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
// }

//if (!function_exists('firstKey'))
//{
    function first_key(array $arr) {
        foreach($arr as $key => $unused) {
            return $key;
        }
        return NULL;
    }

//}
