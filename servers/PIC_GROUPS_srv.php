<?php

// PIC_GROUPS_srv.php -- Server for PIC_GROUPS.php
//10/15/25 dse initial


$update_table="PIC_GROUPS";
$query_table="PIC_GROUPS";
$DEBUG=true;
require("srv_hdr.php");

if (isset($_REQUEST["searcH"])) $srch=$_REQUEST["searcH"]; else $srch="";
$comp=0;
if ($srch <> "") $comp=intval($srch);
if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","inputData={$inputdata}");
$action=$reqdata["action"];
if (isset($reqdata["pic_company"])) $pic_company=$reqdata["pic_company"]; else $pic_company=1;
if (isset($reqdata["pic_group"])) $pic_group=$reqdata["pic_group"]; else $pic_group="";
if (isset($reqdata["pic_desc"])) $pic_desc=$reqdata["pic_desc"]; else $pic_desc="";


// set table def and select and update fields
$uFlds=setFldDef($db,$update_table);
if ($query_table == $update_table) { $qFlds=$uFlds; }
 else                              { $qFlds=setFldDef($db,$query_table); }

$upd_flds=setFlds($db,$uFlds);
$sel_flds=setFlds($db,$qFlds);

if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","Switching={$action}");
switch ($action)
{
 case "fetchall":
 case "fetchSingle":
 {
  $where="";
  $order_by="order by pic_company,pic_group";
  if ($pic_group <> "") $where=<<<SQL
where pic_group = "{$pic_group}"
and pic_company = {$pic_company}

SQL;

  $awhere="";
  $SQL=<<<SQL
select
{$sel_flds}
from {$query_table}
{$where}
{$order_by}

SQL;
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","SQL=" . $SQL);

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
  if (isset($x)) unset($x);
  $x=json_encode($rdata);
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$SQL);
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$x);
  echo $x;
   break;
 } // end fetchs

 case "update":
 {
  $where=<<<SQL
where pic_group = "{$pic_group}"
and pic_company = {$pic_company}

SQL;


  $SQL=<<<SQL
select
{$upd_flds}
from {$update_table}
{$where}

SQL;

  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","In Update Mode SQL=");
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$SQL);
  $currec=array();
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","{$numrows} records");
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
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","{$numrows} records");
  $j=count($currec);
 if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","found {$j} records");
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
   if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$SQL);
   $rc=$db->Update($SQL);
   $msg="({$rc}) Records Saved";
   if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$msg);
   $rdata='{"message":"' . $msg . '"}';
  }
  else
  {
   if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","No fields to Update");
   $rdata='{"message":"No Changes, Record Not Updated!"}';
  }
  $x=$rdata;
  //header('Content-type: application/json');
  //$x=json_encode($rdata);
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$x);
  echo $x;
  } // got a record, update it if needed
 break;
 } // end update

 case "insert":
 {
  $where=<<<SQL
where pic_group = "{$pic_group}"
and pic_company = {$pic_company}

SQL;

  $SQL=<<<SQL
select count(*) as Cnt
from {$update_table}
{$where}

SQL;
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$SQL);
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
   $msg="Pic Group Code {$pic_group} is Already is use, Record not Added.";
   if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$msg);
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
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","upd_flds={$upd_flds}");
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log","updVals={$updVals}");
  $SQL=<<<SQL
 insert into {$update_table} ({$upd_flds})
 values ( {$updVals})

SQL;
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$SQL);
  $rc=$db->Update($SQL);
  $msg="({$rc}) Records Added";
  if ($rc < 1) $msg="An Error Accourred attempting to add the record!";
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$msg);
  $rdata='{"message":"' . $msg . '"}';
  echo $rdata;
  break;
 } // end insert
 case "delete":
 {
  $where=<<<SQL
where pic_group = "{$pic_group}"
and pic_company = {$pic_company}

SQL;

   $SQL=<<<SQL
 delete from {$update_table}
 {$where}

SQL;
  if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$SQL);
  $rc=$db->Update($SQL);
  $msg="({$rc}) Records Deleted";
  if ($rc < 1) $msg="An Error Accourred attempting to Delete the record!";
   if ($DEBUG) wr_log("/tmp/PIC_GROUPS.log",$msg);
   $rdata='{"message":"' . $msg . '"}';
   echo $rdata;
   break;
 } // end delete
} // end switch reqdata action

?>
