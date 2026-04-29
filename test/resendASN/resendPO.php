<?php

require_once("../../include/db_main.php");
require_once("../../include/cl_pwpost.php");
$db=new WMS_DB;


$po=45;

$SQL=<<<SQL
select * from WMSCOMMERR
where errId = {$po}

SQL;

$ret=array();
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
        if (!is_numeric($key)) { $ret[$i]["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
echo "<pre>";
//print_r($ret);
//exit;
$r=array();
if (isset($ret[1])) $r=json_decode($ret[1]["payload"],true); 
if (!isset($r["RcptDtl"])) $r=array();

if (count($r) > 0)
{
 $trans=$r["RcptBegin"]["RcptNum"];
 foreach ($r["RcptDtl"] as $key=>$data)
 {
  $SQL=<<<SQL
select tracking_num from POITEMS
where p_l = "{$data["PL"]}"
and part_number = "{$data["PartNumber"]}"
LIMIT 1
SQL;
 
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $npo=$db->f("tracking_num");
        $r["RcptDtl"][$key]["PONumber"]=$npo;
     }
     $i++;
   } // while i < numrows
 }
print_r($r);
    $fname="/usr1/wmspw/Service/Out/Resend_{$trans}.txt";
    $bfname=$fname;
    $ok=false;
    $k=1;
    while (!$ok)
    {
     if (file_exists($fname))
     {
      $fname="{$bfname}_{$k}";
      $k++;
     }
     else $ok=true;
    } // end not ok

    $pw=new TPOST;
    $textData=json_encode($r);
    $rcc=$pw->Send("Receive",$textData);
    $rccc=json_encode($rcc);
    $oo="{$textData}\nResult\n{$rccc}";
    // write file here with both out and result
    $rc=file_put_contents($fname,$oo, LOCK_EX);
 echo $oo;

}
