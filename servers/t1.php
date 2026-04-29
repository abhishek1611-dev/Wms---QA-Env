<?php
require_once("../include/db_main.php");
$db=new WMS_DB;

$t="ORDER150";
 $r=getToteId($t,1);
echo $r;
 function getToteId($tote_code,$comp=0)
 {
  global $db;
  $ret=-1;
  $awhere="";
  if ($comp > 0) $awhere = "and tote_company = {$comp}";
  $SQL=<<<SQL
select tote_id from TOTEHDR
where tote_code = "{$tote_code}"
{$awhere}

SQL;
  $rc4=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $ret=$db->f("tote_id");
     }
     $i++;
   } // while i < numrows
  return $ret;
 } // end getToteId
?>
