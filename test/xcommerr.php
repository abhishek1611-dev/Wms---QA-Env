<?php
 require_once("../include/db_main.php");
 require_once("../include/onlyascii.php");
 $db=new WMS_DB;

 $upcfile="/tmp/errs.txt";
 $delimiter = "\t";

echo "<pre>";
$rcnt=0;
$fp = fopen($upcfile, 'r');
$oupc="";

$xmit=array();
$xcnt=0;
   $types=array(0=>"",
   1=>"orderShipped",
   2=>"orderReceived",
   3=>"inventoryAdjustment"
  );

$typ=0;
$j=false;
while ( !feof($fp) )
{
 $rcnt++;
 $line = fgets($fp, 2048);
echo "{$line}\n";
 $line=str_replace("\n","",$line);
 if ($rcnt > 0)
 {
  if (!$j)
  {
   $j=strpos($line,"orderShipped");
   if ($j) $typ=1; else $j=strpos($line,"orderReceived");
   if ($j and $typ == 0) $typ=2; else $j=strpos($line,"inventoryAdjustment");
   if ($j and $typ == 0) $typ=3;
   $xmit[$xcnt]["type"]=$types[$typ];
  } // end not j
  if ($j and $typ > 0)
  {
   $k=strpos($line,"data :");
   $y=strpos($line,"result :");
   if ($k) // sent data
   {  
     $xmit[$xcnt]["data"]=substr($line,($k + 5));
   }
   if ($y) // result data
   {  
    $xmit[$xcnt]["result"]=substr($line,($y + 7));
    $ok=false;
    while (!$ok)
    { 
     $l = fgets($fp, 2048);
     $l=str_replace("\n","",$l);
echo "{$l}\n";
     $xmit[$xcnt]["result"].=$l;
     if ($l == "}") $ok=true;
    } // end while loop
    $xcnt++;
    $typ=0;
    $j=false;
   } // end if y
  } // j and type > 0
 } // rcnt > 0
} // end while loop
print_r($xmit);

FC:
fclose($fp);
?>
