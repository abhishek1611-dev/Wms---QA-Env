<?php

// WEB_MENU_srv.php -- Server for WEB_MENU.php
//12/06/21 dse initial


$update_table="WEB_MENU";
$query_table="WEB_MENU";
$DEBUG=true;
require("srv_hdr.php");

if (isset($_REQUEST["searcH"])) $srch=$_REQUEST["searcH"]; else $srch="";
$comp=0;
if ($srch <> "") $comp=intval($srch);
if ($DEBUG) wr_log("/tmp/d.log","inputData={$inputdata}");
$action=$reqdata["action"];
if (isset($reqdata["menu_num"])) $menu_num=$reqdata["menu_num"]; else $menu_num=20;
if (isset($reqdata["menu_line"])) $menu_line=$reqdata["menu_line"]; else $menu_line=0;
if (isset($reqdata["orig_menu_line"])) $orig_menu_line=$reqdata["orig_menu_line"]; else $orig_menu_line=$menu_line;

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
$order_by="order by menu_num,menu_line";
$cond="and";
if ($menu_num > 0) $where="where menu_num = {$menu_num}\n";
else $where="where menu_line = 0\n";

if ($action == "fetchSingle")
{
    $where=<<<SQL
where menu_num = {$menu_num}
  and menu_line = {$menu_line}

SQL;
    $cond="and";
} // end fetchSingle
if (isset($reqdata["priv"]))
{
    $where.=" {$cond} menu_priv <= {$reqdata["priv"]}";
    $cond="and";
}

$awhere="";
if ($srch <> "" and !is_numeric($srch))
{
 $s=strtoupper($srch);
 $awhere=<<<SQL
 and (upper(first_name) like "%{$s}%"
 or upper(last_name) like "%{$s}%")
SQL;
}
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
 $where="where menu_num = {$menu_num} and menu_line = {$orig_menu_line}";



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
where (menu_num = "{$reqdata["menu_num"]}"
and menu_line = "{$reqdata["menu_line"]}")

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
   $msg="Menu # {$reqdata["menu_num"]} and Line# {$reqdata["menu_line"]} is Already is use, Record not Added.";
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
   $SQL=<<<SQL
 delete from {$update_table}
 where menu_num = {$reqdata["menu_num"]}
 and menu_line = {$reqdata["menu_line"]}

SQL;
  if ($DEBUG) wr_log("/tmp/d.log",$SQL);
  $rc=$db->Update($SQL);
  $msg="({$rc}) Records Deleted";
  if ($rc < 1) $msg="An Error Accourred attempting to Delete the record!";
   if ($DEBUG) wr_log("/tmp/d.log",$msg);
   $rdata='{"message":"' . $msg . '"}';
   echo $rdata;
   break;
 } // end delete

 case "getGroups":
 {
 $where="";
 $SQL=<<<SQL
select
group_id, group_desc
from WEB_GROUPS
{$where}
order by group_id

SQL;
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
        if (!is_numeric($key)) { $rdata[$i]["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
$x=json_encode($rdata);
if ($DEBUG) wr_log("/tmp/d.log","in getGroups");
if ($DEBUG) wr_log("/tmp/d.log",$SQL);
if ($DEBUG) wr_log("/tmp/d.log",$x);
if ($DEBUG) wr_log("/tmp/d.log","end getGroups");
echo $x;

 break;
 } // end getGroups
} // end switch reqdata action

?>
