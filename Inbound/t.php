<?php

//in.php -- read erp2wms datafiles, add/upd/delete records from it.
//12/14/21 dse initial

/*TODO
Add wr_log and Debug logging

*/
define('LOGFILE',"/tmp/in.log");
//define('DEBUG',true);

require("config.php");
require("{$wmsInclude}/db_main.php");
require("{$wmsInclude}/quoteit.php");
require("{$wmsInclude}/escQuotes.php");
require("{$wmsInclude}/wr_log.php");
$db=new DB_MySQL;

echo "<pre>";

$fields=array("VEN"=>array(
0=>"vendor",
1=>"name",
2=>"addr1",
3=>"addr2",
4=>"city",
5=>"state",
6=>"zip",
7=>"ctry",
8=>"contact",
9=>"phone",
10=>"email",
11=>"alt_type",
12=>"allow_bo",
13=>"action"
), // end VEN
"PLM"=>array(
0=>"pl_code",
1=>"store",
2=>"desc",
3=>"vend_code",
4=>"perfered_zone",
5=>"perfered_aisle",
6=>"action"
) //end PLM
);

$VEN=array();
$V=0;
$PL=0;
$PLM=array();
$vUpdFlds=array();
$data=file("{$inDir}/vendor.dat");
if (count($data)) 
 foreach ($data as $d)
 {
  $w=explode("|",$d);
  if (count($w))
   {
    switch($w[0])
    {
     case "VEN":
      if (count($vUpdFlds) < 1) $vUpdFlds=setupd_flds($db,"VENDORS");
      if (trim($w[1]) <> "")
      { // vendor code is not empty
       for ($i=0;$i<=13;$i++)
        {
         #$VEN[$V][$fields["VEN"][$i]]=$w[$i+1];
         $VEN[$fields["VEN"][$i]]=$w[$i+1];
        } // end for i
       if (!isset($VEN[$fields["VEN"][13]])) $VEN[$V][$fields["VEN"][13]]=2;
       $vendor=$VEN["vendor"];
       //Update, Insert or Delete the record
       $where=<<<SQL
where vendor = "{$vendor}"

SQL;
     //  $rc=updRecord($db,$VEN,$vUpdFlds,"VENDORS",$where);
print_r($VEN);
exit;
       echo "{$w[1]} {$rc}\n";
       $V++;
      } // vendor code is not empty
     break;
     case "PLM":
     break;
    } // end switch w[0]
   } // end count w
 } // end foreach data

function addRecord($db,$reqdata,$uFlds,$update_table)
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
      if ($key == "user_id") $w="NULL";
      else
      {
       if ($v > 0)
       { // quote it
        //need to properly escape embedded quotes at some point instead of
        //removing them
        $w=escQuotes($w);
        //$w=str_replace("'","\'",$w);
        //$w=str_replace('"','\"',$w);
        $w=quoteit($w);
       } // quote it
       else if ($w == "") $w=0;
      } // fld is not user id
      $val=$w;
      $updVals.="{$comma}{$val}";
  } // end foreach uFlds
 $SQL=<<<SQL
 insert into {$update_table} ({$upd_flds})
 values ( {$updVals})

SQL;
  if (defined('DEBUG')) wr_log(LOGFILE,$SQL);
  $rc=$db->Update($SQL);
  $msg="({$rc}) Records Added";
  if ($rc < 1) 
   {
    $msg="An Error Accourred attempting to add the {$update_table} record!";
    if (defined('DEBUG')) wr_log(LOGFILE,$msg);
   }
  $rdata='{"message":"' . $msg . '"}';
 return($rdata);
} // end addRecord


function updRecord($db,$reqdata,$uFlds,$update_table,$where)
{
 if (trim($where) == "")
 {
  return(false);
  break;
 }
 if (!isset($reqdata["action"])) $reqdata["action"]=2;
 $rdata="";
 $upd_flds="";
 $comma="";
 foreach ($uFlds as $f=>$val)
 {
     if (strlen($upd_flds) > 0) $comma=",";
     $upd_flds.="{$comma}{$f}";
 }

  $SQL=<<<SQL
select
{$upd_flds}
from {$update_table}
{$where}

SQL;

  $currec=array();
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
        if (!is_numeric($key)) { $currec["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
  $foundCount=count($currec);
   switch($reqdata["action"])
   {
    case 1: // delete
    {
     if ($foundCount > 0)
      { // fond record, delete it
       $SQL=<<<SQL
 delete from {$update_table}
 {$where}

SQL;
       if (defined('DEBUG')) wr_log(LOGFILE,$SQL);
       $rc=$db->Update($SQL);
       $msg="({$rc}) Records Deleted";
       if ($rc < 1)
       {
        $msg="An Error Accourred attempting to Delete the {$update_table} record!";
        if (defined('DEBUG')) wr_log(LOGFILE,$msg);
       }
       $rdata='{"message":"' . $msg . '"}';
      } // fond record, delete it
     else
      { // record not found, nothing to delete
       $rdata='{"message":"Record Not Found, Nothing to Delete."}';
      } // record not found, nothing to delete
       return($rdata);
       break;
    } // end delete
   case 0:
   case 2:
    { // add/update
     if ($foundCount < 1)
     {
      $rdata=addRecord($db,$reqdata,$uFlds,$update_table);
      return($rdata);
      break;
     } // foundCount < 1
     else
     { // got a record, update it if needed
      $SQL=<<<SQL
update {$update_table} set
SQL;
      $flds=array();
      $found_diff=0;
      foreach($currec as $f=>$val)
      {
       if (isset($reqdata[$f]) and trim($val) <> trim($reqdata[$f]))
       {
        $val=trim($val);
        $comma="";
        if ($found_diff > 0) $comma=",";
        $found_diff++;
        $q="";
        if ($uFlds[$f] > 0)
        {
         $q='"';
         $reqdata[$f]=escQuotes($reqdata[$f]);
         //$reqdata[$f]=str_replace("'","\'",$reqdata[$f]);
         //$reqdata[$f]=str_replace('"','\"',$reqdata[$f]);
        }
        // 1 last check now that quotes are removed
         $SQL.="{$comma} {$f} = {$q}{$reqdata[$f]}{$q}";
       }
      } // end foreach currec
     $SQL.="\n{$where}";
   
     if ($found_diff > 0)
      {
       if (defined('DEBUG')) wr_log(LOGFILE,$SQL);
       $rc=$db->Update($SQL);
       $msg="({$rc}) Records Saved";
       if ($rc < 1)
       {
        if (defined('DEBUG')) wr_log(LOGFILE,"{$update_table} - {$msg}");
       }
       $rdata='{"message":"' . $msg . '"}';
      }
     else
      {
       $rdata='{"message":"No Changes, Record Not Updated!"}';
      }
     } // got a record, update it if needed
    } // add /update
   } // end switch
 return($rdata);

} // end updRecord
function setupd_flds($db,$update_table)
{
 $u=$db->MetaData($update_table);
$uFlds=array();
foreach ($u as $key=>$v)
 {
   $qote=0;
   if(preg_match('(CHAR|DATE|TIME)', strtoupper($v["Type"])) === 1) { $qote=1;}
   $uFlds[$v["Field"]]=$qote;
 } // end foreach u
return($uFlds);
} // end setupd_flds
?>
