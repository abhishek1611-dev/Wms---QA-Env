<?php

require_once("../servers/cl_ORDERS.php");
$ord=new ORDERS;
//$ord->loadWhseOrder(10081);
$ord->load(10081);

echo "<pre>";
//$out=format_output($ord);
//print_r($out);
//$o=write_output("123494",$out);
//echo $o;

 $d=$ord->Items; // ordered by line num
 $ip=$ord->ItemPull; // ordered by whse loc and only items to pick
 $detail=array();
 $usedLines=array();
 $i=1;
 // Create new detail line with all lines in Itempull then add additional 
 // parts like out of stock and Spec orders
if (count($d) > 0)
{
 foreach ($ip as $det)
 {
  $ln=$det["line_num"];
  $detail[$i]=$d[$ln];
  if (isset($det["qtytopick"])) $detail[$i]["qtytopick"]=$det["qtytopick"];
  if (isset($det["whse_loc"])) $detail[$i]["whse_loc"]=$det["whse_loc"];
  $usedLines[$ln]=true;
  $i++; 
 } // end foreach ip
}
// Add any other lines that are not included in itempull
if (count($d) > 0)
{
 foreach($d as $det)
 {
  $ln=$det["line_num"];
  if (!isset($usedLines[$ln]))
  {
   $detail[$i]=$d[$ln];
   $detail[$i]["qtytopick"]=0;
   $i++;
  }
 } // end foreach detail
} // end count d > 0
print_r($detail);
print_r($ord);



function format_output($ord)
{
 /*

Field          Format     Description
SOH                       Header
OrderId      char(20)   Host Order Id
Company	       char(6)
Date           99/99/9999 Date 
ShipVia        char(3)

SOD                       Detail
OrderId      char(20)   Host Order Id
line_num       numeric
userId         numeric
p_l            char(6)
part_number    char(22)
qty_ship       int(11)
uom            char(3)
inv_code       numeric   Inventory type: 0=Regular, 1=Core, 2=Defective

SOE                      End of Order
OrderId      char(20)  Host Order Id
Sent           numeric   The number of lines outputed


future add 
WMSOrder       numeric
Weight         00000.00
SCACCode       char(4)    ? on length
Status         bool       0=Shipped complete, otherwise, #of lines not shipped

 */
  $out=array();
  $ho=$ord->Order["host_order_num"];
  $rCode="SOH";
  $out[$rCode]["OrderId"]=$ho;
  //$out[$rCode]["WMSOrder"]=$ord->Order["order_num"];
  $out[$rCode]["Company"]=$ord->Order["company"];
  $out[$rCode]["Date"]=date("m/d/Y h:i:s");
  $out[$rCode]["shipVia"]=$ord->Order["ship_via"];
  //$out[$rCode]["Status"]=-1;
  //$out[$rCode]["SCAC"]=getSCAC($db,$ord->Order["ship_via"]);
  $rCode="SOD";
  $i=0;
  if (count($ord->ItemPull) > 0)
  {
   foreach ($ord->ItemPull as $key=>$item)
   {
    $l=$item["line_num"];
    $out[$rCode][$i]["OrderId"]=$ho;
    $out[$rCode][$i]["line_num"]=$l;
    $out[$rCode][$i]["user_id"]=$item["user_id"];
    $out[$rCode][$i]["p_l"]=$ord->Items[$l]["p_l"];
    $out[$rCode][$i]["part_number"]=$ord->Items[$l]["part_number"];
    $out[$rCode][$i]["qty_ship"]=$item["qty_picked"];
    $out[$rCode][$i]["uom"]=$item["uom_picked"];
    $out[$rCode][$i]["location"]=$item["whse_loc"];
    $out[$rCode][$i]["inv_code"]=$ord->Items[$l]["inv_code"];
    $i++;
   } // end foreach ItemPull
  } // end count itemPull > 0
  $rCode="SOE";
  $out[$rCode]["OrderId"]=$ho;
  $out[$rCode]["Sent"]=$i;
 return $out ; 
} // end format_output


function write_output($hostOrder,$output)
{
 // ftype=A = Ascii Pipe Delimted, J=Json
 $outType="txt";
 $outDir="/usr1/wms";

 $ext="txt";
 $mode="w";
 if (strtoupper($outType) == "JSON") $ext="json";
 $order=trim($hostOrder);
 $fname="{$outDir}/ship{$order}.{$ext}";
 $ok=false;
 $i=0;
 while (!$ok)
 {
  $i++;
  if (file_exists($fname)) $fname="{$outDir}/ship{$order}_{$i}.{$ext}";
  else $ok=true;
 } // end while !ok

 if (strtoupper($outType) == "JSON") $data=json_encode($output);
 else
 { // text output
  $data="";
  $o=$output["SOH"];
  $data.="SOH|{$o["OrderId"]}|{$o["Company"]}|{$o["Date"]}|{$o["shipVia"]}\n";
  $o=$output["SOD"];
  $j=count($o);
  //for ($i=0;$i<=$j;$i++)
  if ($j > 0)
  {
   foreach ($o as $fld=>$val)
  {
   $data.="SOD|{$val["OrderId"]}|{$val["line_num"]}|{$val["user_id"]}|{$val["p_l"]}|{$val["part_number"]}|{$val["qty_ship"]}|{$val["uom"]}|{$val["location"]}|{$val["inv_code"]}\n";
  } // end foreach SOS
  } // end for i loop
  $o=$output["SOE"];
  $data.="SOE|{$o["OrderId"]}|{$o["Sent"]}\n";
 }  // text output
 //$rc=file_put_contents($fname,$data, LOCK_EX);
 //return $rc;
return($data);
} // end write_output
