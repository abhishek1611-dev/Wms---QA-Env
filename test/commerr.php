<?php
 require_once("../include/db_main.php");
 require_once("../include/onlyascii.php");
 $db=new WMS_DB;

 $upcfile="/tmp/err1.txt";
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

$ty="";
$typ=0;
$j=false;
while ( !feof($fp) )
{
 $rcnt++;
 $line = fgets($fp, 4096);
//echo "{$line}\n";
 $line=str_replace("\n","",$line);
 if ($rcnt > 0)
 {
   $z=explode("!",$line);
if (1 == 1)
{
   if (isset($z[1])) $data=$z[1];
  if (isset($z[1]))
  {
   if (preg_match("/orderShipped|orderReceived|inventoryAdjustment/",$z[1])) $ty=$z[1];
  if ($ty <> "")
  {
   $xmit[$xcnt]["type"]=$ty;
   if (strpos($z[0],"data:")) // sent data
   {  
     $xmit[$xcnt]["data"]=$z[1];
   }
   if (strpos($z[0],"result :")) // sent data
   {  
    $xmit[$xcnt]["result"]=$z[1];
    $xcnt++;
   } // end result
  } // ty <> ""
  } // z [1] is set
} // end 1 == 2
 } // rcnt > 0
} // end while loop

$xmit1=array();
$orderShipped=1;
$orderReceived=1;
$inventoryAdjustment=1;
if (count($xmit > 0))
{
 foreach ($xmit as $key=>$d)
 {
  $x=$$d["type"];
  $xmit1[$d["type"]][$x]["data"]=$d["data"];
  $xmit1[$d["type"]][$x]["result"]=$d["result"];
  $$d["type"]++;
  $x1=json_decode($d["data"],true);
  $x2=json_decode($d["result"],true);
  //if ($d["type"] == "orderShipped")
  if ($d["type"] == "orderReceived")
  {
  //echo "Sent -------------------------------------------------------------";
//if (trim($x1["RcptBegin"]["RcptNum"]) == "") 
//print_r($x1);
 echo "Doc# {$x1["RcptBegin"]["RcptNum"]} Vendor {$x1["RcptBegin"]["Vendor"]}\n";
  //echo "Result -----------------------------------------------------------";
  //print_r($x2);
 //$zz=explode("=>",$x2["details"][0]);
 $zz=explode(";",$x2["details"][0]);
//print_r($zz);
echo "{$zz[1]}\n";
  //echo "==================================================================\n";
  }
 } // end foreach xmit
} // end count > 0
//print_r($xmit1);

FC:
fclose($fp);
?>
