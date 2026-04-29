<?php
 require_once("../include/db_main.php");
 require_once("../include/onlyascii.php");
 $db=new WMS_DB;

 $upcfile="/usr1/FPS/bc/upc2.txt";
 $delimiter = "\t";

echo "<pre>";
$rcnt=0;
$fp = fopen($upcfile, 'r');
$oupc="";

while ( !feof($fp) )
{
 $rcnt++;
 $line = fgets($fp, 2048);
 if ($rcnt > 1)
 {
    $data = str_getcsv($line, $delimiter);
    if (!isset($data[1])) break;
    $upc=onlyascii($data[0]);
    $pl=onlyascii($data[1]);
    $pn=onlyascii($data[2]);
    $msg="";
    if ($oupc <> "" and $upc == $oupc) $msg= "{$rcnt} WARNING! {$upc} Duplicated in file\n";
    $oupc=$upc;
    $SQL=<<<SQL
select alt_part_number,p_l,part_number
from ALTERNAT, PARTS
where alt_part_number = "{$upc}"
and shadow_number = alt_shadow_num

SQL;

  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $p_l=$db->f("p_l");
        $pnum=$db->f("part_number");
     }
     $i++;
   } // while i < numrows
 if ($numrows > 0)
 {
  if ($p_l <> $pl or $pnum <> $pn)
  {
   echo "{$rcnt} {$upc} for {$pl} {$pn} already on file for {$p_l} {$pnum} {$msg}\n";
  }
 else
  {
   echo "{$rcnt} {$upc} for {$pl} {$pn} already on file {$msg}\n";
  }
 }
 else 
   echo "{$rcnt} {$upc} for {$pl} {$pn} good {$msg}\n";


 } // rcnt > 1
} // end while loop

FC:
fclose($fp);
?>
