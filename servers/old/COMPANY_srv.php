<?php

// COMPANY_srv.php -- Server for COMPANY.php
//12/06/21 dse initial


$update_table="COMPANY";
$query_table="COMPANY";
$DEBUG=true;
require("srv_hdr.php");

if (isset($_REQUEST["searcH"])) $srch=$_REQUEST["searcH"]; else $srch="";
$comp=0;
if ($srch <> "") $comp=intval($srch);
if ($DEBUG) wr_log("/tmp/d.log","inputData={$inputdata}");
$action=$reqdata["action"];
if (isset($reqdata["company_number"])) $company_number=$reqdata["company_number"]; else $company_number=0;
if (isset($reqdata["orig_company"])) $orig_company=$reqdata["orig_company"]; else $orig_company=-1;

//Get Update table definition
$u=$db->MetaData($update_table);
$uFlds=array();
foreach ($u as $key=>$v)
 {
   $qote=0;
   if(preg_match('(CHAR|DATE|TIME)', strtoupper($v["Type"])) === 1) { $qote=1;}
   $uFlds[$v["Field"]]=$qote;
 } // end foreach u
if ($query_table == $update_table)
{ $qFlds=$uFlds; }
else
{
 //Get Query table definition
 $qFlds=array();
 $q=$db->MetaData($query_table);
 foreach ($q as $key=>$v)
 {
   $qote=0;
   if(preg_match('(CHAR|DATE|TIME)', strtoupper($v["Type"])) === 1) { $qote=1;}
   $qFlds[$v["Field"]]=$qote;
 } // end foreach q
}

 //set update fields and types to find which fields need quotes
 $upd_flds="";
 $comma="";
 foreach ($uFlds as $f=>$val)
 {
     if (strlen($upd_flds) > 0) $comma=",";
     $upd_flds.="{$comma}{$f}";
 }
 //set Query fields to select
 $sel_flds="";
 $comma="";
 foreach ($qFlds as $f=>$val)
 {
     if (strlen($sel_flds) > 0) $comma=",";
     $sel_flds.="{$comma}{$f}";
 }

if ($DEBUG) wr_log("/tmp/d.log","Switching={$action}");
switch ($action)
{
 case "fetchall":
 case "fetchSingle":
 {
$where="";
$order_by="order by company_number";
if ($company_number > -1) $where="where company_number = {$company_number}\n";

$awhere="";
$SQL=<<<SQL
select
{$sel_flds}
from {$query_table}
{$where}
{$order_by}

SQL;
if ($DEBUG) wr_log("/tmp/d.log","SQL=" . $SQL);

$rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=0;
  while ($i <= $numrows)
  {
      $db->next_record();
     if ($numrows and $db->Record)
     {
      foreach ($db->Record as $key=>$data)
      {
        if ($action == "fetchSingle") { $rdata[$key]=$data; }
        else { if (!is_numeric($key)) { $rdata[$i]["$key"]=$data; } }
       }
     }
    $i++;
  } // while i < numrows
$x=json_encode($rdata);
if ($DEBUG) wr_log("/tmp/d.log",$SQL);
if ($DEBUG) wr_log("/tmp/d.log",$x);
echo $x;
 break;
 } // end fetchs
 case "update":
 {
 $where="where company_number = {$company_number}\n";



$SQL=<<<SQL
select
{$upd_flds}
from {$update_table}
{$where}

SQL;

if ($DEBUG) wr_log("/tmp/d.log","In Update Mode SQL=");
if ($DEBUG) wr_log("/tmp/d.log",$SQL);
$currec=array();
 $rc=$db->query($SQL);
  $numrows=$db->num_rows();
if ($DEBUG) wr_log("/tmp/d.log","{$numrows} records");
  $i=0;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows and $db->Record)
     {
      foreach ($db->Record as $key=>$data)
       {
        if (!is_numeric($key)) { $currec["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
if ($DEBUG) wr_log("/tmp/d.log","{$numrows} records");
 $j=count($currec);
if ($DEBUG) wr_log("/tmp/d.log","found {$j} records");
 if ($j > 0)
 { // got a record, update it if needed
  $SQL=<<<SQL
update {$update_table} set
SQL;
  $flds=array();
  $found_diff=0;
  foreach($currec as $f=>$val)
  {
   if (isset($reqdata[$f]) and $val <> $reqdata[$f])
   {
     $val=trim($val);
     $comma="";
     if ($found_diff > 0) $comma=",";
     $found_diff++;
     $q="";
     if ($uFlds[$f] > 0)
     {
      $q='"';
      $reqdata[$f]=str_replace("'","",$reqdata[$f]);
      $reqdata[$f]=str_replace('"',"",$reqdata[$f]);
     }
     $SQL.="{$comma} {$f} = {$q}{$reqdata[$f]}{$q}";
   }
  } // end foreach currec
 $SQL.="\n{$where}";

if ($found_diff > 0)
{
 if ($DEBUG) wr_log("/tmp/d.log",$SQL);
 $rc=$db->Update($SQL);
 $msg="({$rc}) Records Saved";
 if ($DEBUG) wr_log("/tmp/d.log",$msg);
 $rdata='{"message":"' . $msg . '"}';
}
else
{
 if ($DEBUG) wr_log("/tmp/d.log","No fields to Update");
 $rdata='{"message":"No Changes, Record Not Updated!"}';

}
$x=$rdata;
//header('Content-type: application/json');
//$x=json_encode($rdata);
if ($DEBUG) wr_log("/tmp/d.log",$x);
echo $x;
 } // got a record, update it if needed


 break;
 } // end update
 case "insert":
 {
  $SQL=<<<SQL
select count(*) as Cnt
from {$update_table}
where company_number = "{$reqdata["company_number"]}"

SQL;
  if ($DEBUG) wr_log("/tmp/d.log",$SQL);
  $Cnt=0;
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
            $Cnt=$db->f("Cnt");
     }
     $i++;
   } // while i < numrows
  if ($Cnt > 0)
  {
   $msg="Company # {$reqdata["company_number"]} is Already is use, Record not Added.";
   if ($DEBUG) wr_log("/tmp/d.log",$msg);
   $rdata='{"message":"' . $msg . '"}';
   echo $rdata;
   break;
  } // end if username or password already exists

  $updVals="";
  $comma="";
  foreach($uFlds as $key=>$v)
  {
      if (strlen($updVals) > 0) $comma=",";
      if (isset($reqdata[$key])) $w=$reqdata[$key]; else $w="";
      if ($key == "user_id") $w="NULL";
      else
      {
       if ($v > 0)
       { // quote it
        //need to properly escape embedded quotes at some point instead of
        //removing them
        $w=str_replace("'","",$w);
        $w=str_replace('"',"",$w);
        $w=quoteit($w);
       } // quote it
       else if ($w == "") $w=0;
      } // fld is not user id
      $val=$w;
      $updVals.="{$comma}{$val}";
  } // end foreach uFlds
  if ($DEBUG) wr_log("/tmp/d.log","upd_flds={$upd_flds}");
  if ($DEBUG) wr_log("/tmp/d.log","updVals={$updVals}");
  $SQL=<<<SQL
 insert into {$update_table} ({$upd_flds})
 values ( {$updVals})

SQL;
  if ($DEBUG) wr_log("/tmp/d.log",$SQL);
  $rc=$db->Update($SQL);
  $msg="({$rc}) Records Added";
  if ($rc < 1) $msg="An Error Accourred attempting to add the record!";
   if ($DEBUG) wr_log("/tmp/d.log",$msg);
   $rdata='{"message":"' . $msg . '"}';
   echo $rdata;
 break;
 } // end insert
 case "delete":
 {
  if (1 == 2)
  { // rem out, delete not allowed
   $SQL=<<<SQL
 delete from {$update_table}
 where company_number = {$reqdata["company_number"]}

SQL;
  if ($DEBUG) wr_log("/tmp/d.log",$SQL);
  $rc=$db->Update($SQL);
  $msg="({$rc}) Records Deleted";
  if ($rc < 1) $msg="An Error Accourred attempting to Delete the record!";
  } // rem out, delete not allowed
   $msg="Deleting a Company Record is not allowed";
   if ($DEBUG) wr_log("/tmp/d.log",$msg);
   $rdata='{"message":"' . $msg . '"}';
   echo $rdata;
   break;
 } // end delete

} // end switch reqdata action

?>
