<?php

// pickOrder.php -- Discrete Order Picking, 1 Order at a time
// 03/15/22 dse initial
/*TODO
*/

//echo "<pre>";
//print_r($_REQUEST);
//echo "</pre>";

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir) . "/";

$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/cl_rf.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/db_main.php");
require_once("../include/restSrv.php");

$RESTSRV="http://{$wmsIp}{$wmsServer}/PICK_srv.php";
$comp=$wmsDefComp;
$db=new WMS_DB;

// Application Specific Variables -------------------------------------
$temPlate="generic";
$title="Picking";
$panelTitle="Order #";
//$SRVPHP="{$wmsServer}/COMPANY_srv.php";
//$DRPSRV="{$wmsServer}/dropdowns.php";
// end application specific variables ---------------------------------


if (!isset($msg)) $origMsg="";
else $origMsg=$msg;
$msg="";
$msgcolor="";
$js="";
if (isset($func) and $func == "sOrder")
{
 unset($func);
 if (isset($scaninput)) unset($scaninput);
 if (isset($hostordernum)) unset($hostordernum);
 if (isset($orderFound)) unset($orderFound);
}
if (!isset($B1)) $B1="";
if (!isset($scaninput)) $scaninput="";
if (!isset($func)) $func="enterOrd";

switch ($func)
{
 case "enterOrd":
 {
  if (isset($scaninput) and $scaninput <> "")
  {
   //get Order by host Order num
   $req=array("action"=>"orderToPick",
  "company"=>$comp,
  "user_id" => $UserID,
  "host_order_num"=>$scaninput
   );
   $rc=restSrv($RESTSRV,$req);
   $ord1=(json_decode($rc,true)); 
   if (count($ord1) < 1)
   {
    $msg="Order not Found";
    $msgcolor="red";
    $extra_js="";
    $mainSection=enterOrder($msg,$msgcolor);
    $mainSection.=setPlaySound($playsound);
    $mainSection.=$extra_js;
   }  // end order not found
   else
   { // order found
    $ord=$ord1[1];
    $title="Order {$ord["host_order_num"]}";
    $color="green";
  
    $mainSection=letsPick($ord,"Lets Pick It");
   } // order found
  } // scaninput <> ""
  else
  { // no scaninput
   $extra_js="";
   $mainSection=enterOrder("","blue");
   $mainSection.=$extra_js;
  } // no scaninput
 break;
 } // end case enterOrd
 case "letsPick":
 {
  $scaninput=$hostordernum;
  //get Order by host Order num
   $req=array("action"=>"orderToPick",
  "company"=>$comp,
  "user_id" => $UserID,
  "host_order_num"=>$scaninput
   );
   $rc=restSrv($RESTSRV,$req);
   $ord1=(json_decode($rc,true));
echo "<pre>";
print_r($req);
print_r($ord1);
   if (isset($ord1[1]))
   {
    $ord=$ord1[1];
    $status=$ord["order_stat"];
   }
   else $status=9;
   if ($status == 2 and $B1 == "Lets Help Pick") $status=1;
   switch ($status)
   {
     case 0:
     case 1:
     case 2:
      { // good to go
       $req=array("action" => "fetchPickOrder",
    "company" => 1,
    "user_id" => $UserID,
    "order_num" => $ord["order_num"],
    "line_num" => 0,
    "zone" => ""
);
       $rc=restSrv($RESTSRV,$req);
       $line1=(json_decode($rc,true)); 
echo "<pre>";
print_r($req);
print_r($line1);
       if (isset($line1[1]))
       {
        $line=$line1[1];
        //flag order as being picked
        $req=array("action" => "flagOrder",
    "company" => 1,
    "user_id" => $UserID,
    "order_num" => $ord["order_num"],
    "line_num" => $line["line_num"],
    "pull_num" => $line["pull_num"],
    "zone" => $line["whse_loc"]
);
       $rc=restSrv($RESTSRV,$req);
       $updrc=(json_decode($rc,true)); 
//echo "<pre>";
//print_r($req);
//print_r($updrc);
//echo "</pre>";
   if (!isset($msg)) $msg="";    
        $title="Order {$ord["host_order_num"]}";
        $color="blue";
        $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="pickGoToBin">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="hostordernum" id="hostordernum" value="{$hostordernum}">
  <input type="hidden" name="bintoScan" id="bintoScan" value="{$line["whse_loc"]}">
  <input type="hidden" name="orderNumber" id="orderNumber" value="{$line["ord_num"]}">
  <input type="hidden" name="lineNumber" id="lineNumber" value="{$line["line_num"]}">
  <input type="hidden" name="pullnum" id="pullnum" value="{$line["pull_num"]}">
  <input type="hidden" name="shadow" id="shadow" value="{$line["shadow"]}">
  <input type="hidden" name="p_l" id="p_l" value="{$line["p_l"]}">
  <input type="hidden" name="part_number" id="part_number" value="{$line["part_number"]}">
  <input type="hidden" name="part_desc" id="part_desc" value="{$line["part_desc"]}">
  <input type="hidden" name="uom" id="uom" value="{$line["uom"]}">
  <input type="hidden" name="qtytopick" id="qtytopick" value="{$line["qtytopick"]}">
  <input type="hidden" name="qtypicked" id="qtypicked" value="{$line["qty_picked"]}">
HTML;
    
        $color="blue";
        $qty=$line["qtytopick"] - $line["qty_picked"];
        $fieldPrompt="Scan Bin";
        $fieldPlaceHolder="Scan Bin {$line["whse_loc"]} Label";
        $fieldId=" id=\"whse_loc\"";
        $fieldTitle="Go to Bin {$line["whse_loc"]} and Scan Bin Label";
        $msg=<<<HTML
{$line["p_l"]} {$line["part_number"]} {$line["part_desc"]} (qty {$qty})
<br>
Go to Bin {$line["whse_loc"]} and Scan Bin Label
HTML;

        $data=array("formName"=>"form1",
              "formAction"=>$thisprogram,
              "hiddens"=>$hiddens,
              "color"=>"w3-{$color}",
              "onChange"=>"do_submit();",
              "fieldType"=>"text",
              "fieldValue"=>"",
              "fieldPrompt"=>$fieldPrompt,
              "fieldPlaceHolder"=>$fieldPlaceHolder,
              "fieldName"=>"binLocation",
              "fieldId"=>$fieldId,
              "fieldTitle"=>$fieldTitle,
              "msg"=>$msg,
              "msg2"=>"",
              "function"=>""
    );
         $mainSection=frmtScreen($data,$thisprogram,"pickBin");
       } // end count line1 < 1
       break;
      } // good to go
     case 200: // should be 2
      { // uh ooh, someone else may have picked up the order or the order is deleted
echo "<pre>";
print_r($_REQUEST);
exit;
        //get Order by host Order num
        $req=array("action"=>"orderToPick",
       "company"=>$comp,
        "user_id" => $UserID,
       "host_order_num"=>$scaninput
        );
        $rc=restSrv($RESTSRV,$req);
        $ord1=(json_decode($rc,true));

echo "<pre> someone else picked up this order";
print_r($ord1);
exit;
       break;
      } // uh ooh, someone else may have picked up the order or the order is deleted
     case 3: // in packing aleady
      {
       break;
      }
     case 4: // in shipping aleady
      {
       break;
      }
     case 5:
     case 6:
     case 7: 
      { // order is complete
       break;
      } // order is complete
     default:
      { // uh ooh, order is no longer on file
       break;
      } // uh ooh, order is no longer on file
   } // end switch status
  break;
 } // end case letsPick
 case "pickGoToBin":
 {
//get pick line item, display screen for user to pick the part
// if qty > 1, let em enter it, but return submits 1, they may have to scan more parts
  //get Order by host Order num
  $req=array("action"=>"fetchPickOrder",
  "company"=>$comp,
  "user_id" => $UserID,
  "order_num"=>$orderNumber,
  "line_num"=>$lineNumber,
  "pull_num"=>$pullnum
  );
  $rc=restSrv($RESTSRV,$req);
  $line1=(json_decode($rc,true));
//echo "<pre> line";
//print_r($line);
////print_r($_REQUEST);
//exit;
  if (isset($line1[1]))
   {
    $line=$line1[1];
    if (!isset($msg)) $msg="";
    $title="Order {$hostordernum}";
    $color="blue";
    $part="{$line["p_l"]} {$line["part_number"]}";
    $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="pickScanPart">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="hostordernum" id="hostordernum" value="{$hostordernum}">
  <input type="hidden" name="bintoScan" id="bintoScan" value="{$line["whse_loc"]}">
  <input type="hidden" name="orderNumber" id="orderNumber" value="{$line["ord_num"]}">
  <input type="hidden" name="lineNumber" id="lineNumber" value="{$line["line_num"]}">
  <input type="hidden" name="pullnum" id="pullnum" value="{$line["pull_num"]}">
  <input type="hidden" name="shadow" id="shadow" value="{$line["shadow"]}">
  <input type="hidden" name="p_l" id="p_l" value="{$line["p_l"]}">
  <input type="hidden" name="part_number" id="part_number" value="{$line["part_number"]}">
  <input type="hidden" name="part_desc" id="part_desc" value="{$line["part_desc"]}">
  <input type="hidden" name="uom" id="uom" value="{$line["uom"]}">
  <input type="hidden" name="qtytopick" id="qtytopick" value="{$line["qtytopick"]}">
  <input type="hidden" name="qtypicked" id="qtypicked" value="{$line["qty_picked"]}">
HTML;
    $color="blue";
    $qty=$line["qtytopick"] - $line["qty_picked"];
    $fieldPrompt="Scan Part";
    $fieldPlaceHolder="Scan Part {$part}";
    $fieldId=" id=\"part_number\"";
    $fieldTitle=" title=\"I'm at {$line["whse_loc"]}, Scan {$part}\"";
    $msg=<<<HTML
I'm at {$line["whse_loc"]}, Scan {$part}&nbsp;&nbsp;&nbsp; (qty {$qty} {$line["uom"]})
HTML;
    $msg2="";
    if ($qty > 1)
    {
     $msg2="<span class=\"w3-red\">Total Quantity is <strong>{$qty}</strong></span>";
    }
    $data=array("formName"=>"form1",
              "formAction"=>$thisprogram,
              "hiddens"=>$hiddens,
              "color"=>"w3-{$color}",
              "focusField"=>"partnumber",
              "fields"=>array(
               1=>array(
                "onChange"=>"do_submit();",
                "fieldType"=>"text",
                "fieldValue"=>"",
                "fieldPrompt"=>$fieldPrompt,
                "fieldPlaceHolder"=>$fieldPlaceHolder,
                "fieldName"=>"partnumber",
                "fieldId"=>$fieldId,
                "fieldTitle"=>$fieldTitle,
                "postPrompt"=>""
                ),
               2=>array(
                "onChange"=>"",
                "fieldType"=>"number",
                "fieldValue"=>1,
                "fieldPrompt"=>"Qty",
                "fieldPlaceHolder"=>"",
                "fieldName"=>"qty",
                "fieldId"=>"qtyid",
                "fieldTitle"=>"Adjust Quantity",
                "postPrompt"=>"&nbsp;{$line["uom"]} {$msg2}"
                )
               ),
              "origMsg"=>$origMsg,
              "msg"=>$msg,
              "msg2"=>"",
              "function"=>""
    );
    $mainSection=frmtScreen($data,$thisprogram,"pickPart");
   } // end line[1] is set

   break;
 } // end case pickGoToBin
 case "pickScanPart":
 {
//get pick line item, display screen for user to pick the part
// if qty > 1, let em enter it, but return submits 1, they may have to scan more parts
  //get Order by host Order num
  $req=array("action"=>"fetchPickOrder",
  "company"=>$comp,
  "user_id" => $UserID,
  "order_num"=>$orderNumber,
  "line_num"=>$lineNumber,
  "pull_num"=>$pullnum
  );
  $rc=restSrv($RESTSRV,$req);
  $line1=(json_decode($rc,true));
  if (isset($line1[1]))
  {
    $line=$line1[1];
    $part=chkPart($partnumber,$comp);
    if ($part["numRows"] == 1)
    { // got the part check to make sure it's correct
     if ($part["Result"]["shadow_number"] == $line["shadow"])
      { // we have the correct part
  echo "part is correct";
        //check that this part is in this bin
        $binNum=0;
        foreach($part["WhseLoc"] as $rec=>$wl)
        {
         if ($wl["whs_location"] == $line["whse_loc"])
         {
          $binNum=$rec;
          break;
         } //good bin
        } // end for each whseloc
       if ($binNum > 0) echo ", good Bin"; else echo ", Incorrect Bin";
       $goodQty=false;
       //check that we have not more that the correct qty
       if ($qty > $line["qtytopick"])
       { // they picked to many
   echo " OVERAGE, you picked to many, please re-scan and enter the correct qty";
        $msg="OVERAGE, only {$line["qtytopick"]} needed, picked {$qty},<br> please re-scan and enter the correct qty";

        $htm=<<<HTML
<!DOCTYPE html>
<html>
<body onload="document.form1.submit()">
<form name="form1" action="{$thisprogram}" method="get">
 <input type="hidden" name="func" id="func" value="pickGoToBin">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="hostordernum" id="hostordernum" value="{$hostordernum}">
  <input type="hidden" name="bintoScan" id="bintoScan" value="{$line["whse_loc"]}">
  <input type="hidden" name="orderNumber" id="orderNumber" value="{$line["ord_num"]}">
  <input type="hidden" name="lineNumber" id="lineNumber" value="{$line["line_num"]}">
  <input type="hidden" name="pullnum" id="pullnum" value="{$line["pull_num"]}">
  <input type="hidden" name="shadow" id="shadow" value="{$line["shadow"]}">
  <input type="hidden" name="p_l" id="p_l" value="{$line["p_l"]}">
  <input type="hidden" name="part_number" id="part_number" value="{$line["part_number"]}">
  <input type="hidden" name="part_desc" id="part_desc" value="{$line["part_desc"]}">
  <input type="hidden" name="uom" id="uom" value="{$line["uom"]}">
  <input type="hidden" name="qtytopick" id="qtytopick" value="{$line["qtytopick"]}">
  <input type="hidden" name="qtypicked" id="qtypicked" value="{$line["qty_picked"]}">
  <input type="hidden" name="msg" id="msg" value="{$msg2}">
</form>
</body>
</html>

HTML;
       echo $htm;
       exit;
       } // they picked to many
      else $goodQty=true;
      if ($goodQty) echo ", Qty is Correct";
      if ($qty < $line["qtytopick"]) echo ", but we need " . ($line["qtytopick"] - $line["qty_picked"]);
        
      } // we have the correct part
     else
      { // not the correct part
      } // not the correct part
    } // got the part check to make sure it's correct
    else if ($part["numRows"] > 1)
    { // uh ohh, the have more than 1 part
    }  // uh ohh, the have more than 1 part
   else
    { // nof part
    } // nof part
echo "<pre> request";
print_r($_REQUEST);
echo "line";
print_r($line1);
echo "part";
print_r($part);
exit;
   //check if part pulled is correct
   //update itempull, then check if more parts to pick on this order
   // {
   //if so, if next part is in this bin goto pickGoToBin
   //                    else goto letsPick
   // }
   // if not, display complete screen
  } // end isset(line1[1])
  break;
 } // end pickScanPart
 case "pickComplete":
 {
  break;
 } // end pickComplete
} // end switch func

//Read the vue app script from the js directory ************
//$conf=array( "extension"=>'js', "theme"=>'js');
//$data=array("SRVPHP"=>"{$SRVPHP}","DRPSRV"=>"{$DRPSRV}");
//$vueAppScript=$parser->parse($temPlate,$data,$conf);
$otherScripts="";

//******************************************************

//Display Header
$pg=new displayRF;
$pg->viewport="1.10";
$pg->dispLogo=false;
if (isset($ord["host_order_num"])) $title="Order {$ord["host_order_num"]}";
if (isset($title)) $pg->title=$title;
if (isset($color)) $pg->color=$color; else $color="blue";
$ejs="";
if (isset($nh) and $nh > 0)
{
 $pg->noHeader=true; 
 $ejs=<<<HTML
<script>
 if ( window !== window.parent ) 
 {
  parent.document.getElementById('pageTitle').innerHTML="{$pg->title}";
 }
</script>

HTML;
}
else $nh=0;
$pg->title=$title;
if ($color == "green") $color="#47d147";
$js.=<<<HTML
{$ejs}
<script>
function do_reset(arg)
{
 document.form1.func.value=arg;
 document.form1.submit();
}

</script>
<style>
.myRed
{
color:#fff!important;
background-color:#ff7777!important
}
<style>
html,body,h1,h2,h3,h4,h5 {font-family: "Raleway", sans-serif}
.binbutton {
    background-color: #2196F3;
    border: none;
    border-radius: 8px;
    color: white;
    padding: 15px 32px;
    text-align: center;
    text-decoration: none;
    display: inline-block;
    font-size: 20px;
    margin: 4px 2px;
    cursor: pointer;
}
.binbutton:disabled {
    background-color: #dddddd;
}
.binbutton:enabled {
    background-color: {$color};
}
</style>
HTML;
$pg->jsh=$js;
if ($msg <> "") $pg->msg=$msg;
if ($msgcolor <> "")
{
 $pg->color=$msgcolor;
}
$pg->Display();

//Rest of page
$htm=<<<HTML
  {$mainSection}
  {$otherScripts}
 </body>
</html>

HTML;
echo $htm;

function frmtScreen($data,$thisprogram,$temPlate="generic")
{
 $ret="";
 $parser = new parser;
 $parser->theme("en");
 $parser->config->show=false;
 $ret=$parser->parse($temPlate,$data);
 $ret.=<<<HTML
<script>
function do_submit()
{
 document.{$data["formName"]}.submit();
}
</script>
HTML;

 return $ret;

} // end frmtScreen

function setPlaySound($playsound)
{
 $htm="";
 if ($playsound)
 {
   $htm=<<<HTML
<audio controls autoplay hidden>
  <source src="/Bluejay/sounds/psycho.wav" type="audio/wav">
</audio>
HTML;
 }
 return $htm;
} // end setPlaySound

function enterOrder($msg,$color)
{
 global $thisprogram;
 global $nh;
 $msghtm="";
 if (trim($msg) <> "") $msghtm=<<<HTML
  <input type="hidden" name="msg" id="msg" value="{$msg}">

HTML;
     $hiddens=<<<HTML
  {$msghtm}<input type="hidden" name="func" id="func" value="enterOrd">
  <input type="hidden" name="nh" value="{$nh}">
HTML;
    $fieldPrompt="Order Number";
    $fieldPlaceHolder="Scan or enter Order #";
    $fieldId=" id=\"orderNum\"";
    $fieldTitle=" title=\"Scan or Enter Order Number\"";
    $extra_js="";

    $data=array("formName"=>"form1",
              "formAction"=>$thisprogram,
              "hiddens"=>$hiddens,
              "color"=>"w3-{$color}",
              "onChange"=>"do_submit();",
              "fieldType"=>"text",
              "fieldValue"=>"",
              "fieldPrompt"=>$fieldPrompt,
              "fieldPlaceHolder"=>$fieldPlaceHolder,
              "fieldName"=>"scaninput",
              "fieldId"=>$fieldId,
              "fieldTitle"=>$fieldTitle,
              "msg"=>$msg,
              "msg2"=>"",
              "function"=>""
    );
  $htm=frmtScreen($data,$thisprogram);
  return $htm;

} // end enterOrder
function letsPick($ord,$B1Prompt)
{
 global $thisprogram;
 global $title;
 global $nh;
 $odate=date("m/d/Y",strtotime($ord["date_required"]));
 $htm=<<<HTML
<div class="col-md-8">
   <div class="panel-body">
    <div class="table-responsive">
     <form name="form1" action="{$thisprogram}" method="get">
      <input type="hidden" name="func" value="letsPick">
      <input type="hidden" name="nh" value="{$nh}">
      <input type="hidden" name="orderFound" value="{$ord["order_num"]}">
      <input type="hidden" name="hostordernum" value="{$ord["host_order_num"]}">
      <table class="table table-bordered table-striped">
       <tr>
        <th class="FieldCaptionTD">Order #</th>
        <th class="FieldCaptionTD">Customer</th>
        <th class="FieldCaptionTD" colspan="3">Name</th>
       </tr>
       <tr>
        <td>{$ord["host_order_num"]}</td>
        <td>{$ord["customer_id"]}</td>
        <td colspan="3">{$ord["name"]}</td>
       </tr>
       <tr>
        <th class="FieldCaptionTD">Priority</th>
        <th class="FieldCaptionTD">Ship Via</th>
        <th class="FieldCaptionTD">Zones</th>
        <th class="FieldCaptionTD">Num Lines</th>
        <th class="FieldCaptionTD">Required</th>
       </tr>
       <tr>
        <td>{$ord["priority"]}</td>
        <td>{$ord["ship_via"]}</td>
        <td>{$ord["zones"]}</td>
        <td align="right">{$ord["num_lines"]}</td>
        <td>{$odate}</td>
       </tr>
       <tr>
        <td colspan="5">
         <button class="binbutton" id="B1" name="B1" onclick="document.form1.submit();">{$B1Prompt}</button>
         <button class="binbutton" id="B2" name="B2" onclick="do_reset('sOrder');">Cancel</button>
       </tr>
      </table>
     </form>
    </div>
   </div>
  </div>
HTML;
  return $htm;
} // end letsPick
function chkPart($pnum,$comp)
{
 global $main_ms;
 $ret=array();
 $ret["upc"]=$pnum;
 $ret["comp"]=$comp;
 $pr=new PARTS;
 $pnum=trim($pnum);
 $ret=$pr->chkPart($pnum,$comp);
 return $ret;
} // end chkPart
?>
