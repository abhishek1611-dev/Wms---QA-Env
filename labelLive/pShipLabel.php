<?php
// pShipLabel.php -- Print Label Live
// designed to be put in a div or iframe so any place an order is displayed
// you can print a ship label for it.
//
// 01/03/25 dse initial
// 03/25/26 dse allow to run in background when finalizing order

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);
if (!isset($orderNum)) exit;
if (!isset($comp)) exit;
if (!isset($copies)) $copies=0;
if (!isset($bkGround)) $bkGround=0;

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

$debug=false;

if ($debug)
{
 echo "<pre>";
 print_r($_REQUEST);
 echo "</pre>";
}

require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/cl_llXmit.php");
require_once("{$wmsInclude}/get_option.php");
require_once("{$wmsInclude}/wr_log.php");

$thisprogram=basename($_SERVER["PHP_SELF"]);
$db = new WMS_DB;
$labelId=get_option($db,$comp,501);
if (intval($labelId) < 1) exit; // Ship Labels not setup for this comp

if ($bkGround > 0)
{ // BackGround, host order was passed in
 $SQL=<<<SQL
select order_num from ORDERS where host_order_num = "{$orderNum}"

SQL;
  $hostOrderNum=$orderNum;
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $orderNum=$db->f("order_num");
     }
     $i++;
   } // while i < numrows

} // BackGround, host order was passed in
$thisprogram=basename($_SERVER["PHP_SELF"]);
$title="Shipping Label";

$w2=print_r($_REQUEST,true);
wr_log("/tmp/pShipLabel.log","Order: {$orderNum}\nRequest{$w2}");
if (isset($func) and $func == "shipLabel" and $copies > 0)
 { // print labels for copies entered
  $ll = new LabelLive;
  $ll->init($db,$comp,$labelId,$copies);
  //$ll->init($comp,$labelId,$copies);
  $rc=$ll->getData("$orderNum","iship");
  if (!$rc)
  {
   echo "{$orderNum} not found";
   exit;
  }
    //[company] => 1
    //[company_name] => The Warehouse of Parts
    //[company_address] => 456 Main
    //[company_city] => AnyTown, CA 91123
    //[ctry] => 
    //[order_num] => 10225
    //[priority] => 1
    //[enter_by] => 12/15/2025
    //[enter_date] => 12/31/1969
    //[ship_via] => 
    //[copies] => 1

    $data=array();
    $data["ITEM_COUNT"] = $rc["ITEM_COUNT"];
    $data["ITEM_INDEX"] = "<b>1</b>"; // pgk this of y
    if ($rc["PO_NUMBER"] == "") $rc["PO_NUMBER"]=" ";
    $data["PO_NUMBER"] = $rc["PO_NUMBER"];
    $data["CUSTOMER_NUMBER"]=$rc["CUSTOMER_NUMBER"];
    $data["TOTAL_ITEMS_IN_ORDER"] = ""; // pgk x of this
    $data["TOTAL_ITEMS_IN_ORDER"] = $data["ITEM_INDEX"];
    $data["ITEM_DESCRIPTION"] =  $rc["ITEM_DESCRIPTION"];
    $data["CUSTOMER_NAME"] = $rc["CUSTOMER_NAME"];
    $data["CUSTOMER_ADDR"] = $rc["CUSTOMER_ADDR"];
    $data["CUSTOMER_CITY"] = $rc["CUSTOMER_CITY"];
    //$data["CUSTOMER_ADDRESS"] = rnl($rc["CUSTOMER_ADDRESS"]);
    $data["PART_NUMBER"] = $rc["PART_NUMBER"];
    $data["LINE_CODE"] = $rc["LINE_CODE"];
    $data["ORDER_NUMBER"] = $rc["ORDER_NUMBER"] ;
    $data["LOGO_URL"] = $rc["LOGO_URL"];
    $data["SHIPPING_INSTRUCTIONS"] =  $rc["SHIPPING_INSTRUCTIONS"];
    $data["SPECIAL_INSTRUCTIONS"] =  $rc["SPECIAL_INSTRUCTIONS"];
    $data["IS_NOT_ORDER_ONLY"] = "false";
    $data["ORDER_DATE"] = $rc["ORDER_DATE"];
  //$w2=print_r($data,true);
  //wr_log("/tmp/pShipLabel.log","Data: {$w2}");

//echo "<pre>";
//print_r($data);
//exit;
 
  $rc1=$ll->llprint($data,$copies);
  $s="";
  $s1="";
  if ($copies > 1)
  {
   $s="s";
   $s1="{$copies} ";
  }
  $title="{$s1}Label{$s} Printed";
  $copies=1;

  if ($debug) echo "<pre>\nResult {$ll->status}\n</pre>";
  wr_log("/tmp/pShipLabel.log","Result {$ll->status}");
 } // print labels for copies entered

if ($bkGround > 0) exit;
$copies=1;
$htm=<<<HTML
<!DOCTYPE html>
<html>
<head>
 <meta charset="utf-8" />
 <title>{$title}</title>
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <link rel="stylesheet" href="/wms/Themes/Multipads/Style.css">
 <link rel="stylesheet" href="/wms/assets/css/wms.css">
 <script>
 function do_print()
 {
  document.form1.submit();
 }
 </script>
 <style>
  input[type='number']{
    width: 60px;
} 
 </style>
</head>
<body>

       <form name="form1" action="{$thisprogram}" method="get">
        <input type="hidden" name="func" id="func" value="shipLabel">
        <input type="hidden" name="orderNum" id="order_num" value="{$orderNum}">
        <input type="hidden" name="comp" id="comp" value="{$comp}">
        <div class="FormSubHeaderFont">{$title}</div>
        <div>
         <label class="title"><br>Copies</label>
          <input class="w3-white" type="number" size="4" name="copies" value="1" min="0" max "99"/>
        </div>
        <div>
        <button class="binbutton-small" onclick="do_print();">Print</button>
        </div>
       </form>

</body>
</html>
HTML;

echo $htm;
function rnl($in)
{
 return str_replace("\n"," ",$in);
}
?>
