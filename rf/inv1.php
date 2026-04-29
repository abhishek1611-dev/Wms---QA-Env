<?php

// inv1.php -- Inventory
// 12/02/22 dse initial
// 10/01/24 dse cleanup and fine tune as a starting point
/*TODO
screen 1, ask;
	Scheduled counts
		Shows existing cycle/ phys counts, user then selects,
		scans a bin for starting point and system guides them thru
		for parts going forward from first bin. 

	New Count by Part
                User scans or enters part, system directs them to each
		bin containing that part

	New Count by Bin
		User scans bin, then all parts in that bin
 		Also used for initial inventory
		if primary bin is blank, assigns first bin instance of
		that part as primary
*/
session_start();

//echo "<pre> REQUEST=";
//print_r($_REQUEST);
//echo "</pre>";
//PHPINFO(INFO_VARIABLES);
if (isset($_REQUEST["B2"]) and $_REQUEST["B2"] == "cancel")
{
} // end b2 is set

$dispBin="";
$lastPart="";
$lastScan="";
$lastQty="";
// Standard Program setup --------------------------------------------------------
foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

if (get_cfg_var('wmsdir') !== false) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

if (!isset($nh)) $nh=0;
$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/chklogin.php");
require_once("{$wmsInclude}/cl_rf1.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/db_main.php");
require_once("../include/restSrv.php");
// require_once("{$wmsInclude}/cl_PARTS2.php");
// require_once("{$wmsInclude}/date_functions.php");
// require_once("pb_utils.php");

// added these 2 to format display other locations for a part
require_once("dispBin.php");
require_once("collapse.php");


$PARTSRV="http://{$wmsIp}{$wmsServer}/whse_srv.php";
// will need these 2 when we go multi company
//$SRVPHP="{$wmsServer}/COMPANY_srv.php";
//$DRPSRV="{$wmsServer}/dropdowns.php";

$comp=$wmsDefComp;
$db=new WMS_DB;
// End Standard Program setup ----------------------------------------------------

// Application Specific Variables -------------------------------------
$temPlate="generic1";
$title="Inventory";
if (!isset($p_l)) $p_l="";
if (isset($lastPart) and $lastPart <> "") $title="Last Part # {$p_l} {$lastPart}";
$panelTitle="Inventory";
// end application specific variables ---------------------------------

if (!isset($func)) $func="startInv";
if (!isset($msg)) $msg="";
if ($func == "choosePart")
{
 $func="scanPart";
 $lastScan=$partNumber;
 $lastPart="";
 $shadow="";
}
if ($func == "chooseType" and isset($R1))
{
 if ($R1 == "-3") $func="scanBin";
 if ($R1 == "-2") $func="scanPart";
 if ($R1 > 0)
 {
  $ctrlNum=$R1;
  $func="scanBin";
 }
} // end choosetype

if (!isset($ctrlNum)) $ctrlNum=0;
if (isset($R1))
{
 if ($R1 > 0) $ctrlNum=$R1;  else $ctrlNum=0;
} // end R1 is set

$qtyOverride=false;
if ($func == "enterQty" and isset($entQty))
 {
  $partNumber=$lastPart;
  $qtyOverride=true;
  $func="scanPart";
 }

if ($ctrlNum < 1 and isset($R1)) 
{
  $ctrlNum=getCtrl($comp);
  $userId=$_SESSION["wms"]["UserID"];
  $t=-$R1;
  $rc=addBatch($db,$ctrlNum,$comp,$userId,0,$t);
  unset($t);
//echo "ctrlNum={$ctrlNum}";
}


if ($func == "palletToMove" and $toteId == "" and $B1 == "submit") $func="scanScreen";
if ($func == "movingPallet" and $newLoc == "" and $B1 == "submit") $func="palletToMove";
if ($func == "whatToDo")
{
 if (isset($R1))
 { // user answered what to do
  $func="askPart";
 } // user answered what to do
} // end func == whatToDo


//Record noUPC part found in this bin
// Future, add new screen to record Part number and qty of part with no UPC
if ($func == "scanPart" and isset($B4) and $B4 == "noUPC")
{
 if (isset($theBin) and $theBin <> "")
  {
   $lastPart="";
   $rc=recordError($db,$ctrlNum,0,$theBin,$theBin,"noUPC","","NUPC",0);
  } // end NF and valid bin
}

if ($func == "donePressed" and isset($B2) and $B2 == "cancel")
{
 $toteId="";
 $title="Inventory";
 $func="startInv";
} // end donePressed

if ($func == "donePressed" and isset($B2) and $B2 == "done")
{
 require("{$wmsInclude}/backToMenu.php");
}
if (isset($theBin) and $func == "scanBin")
   {
    $result=procScan($theBin,$comp);
    $lastScan=$theBin;
//echo "<pre> from scanBin";
//print_r($result);
//echo "</pre>";

    if ($result["infoType"] == "NF") $msg="Invalid Bin";
    if (isset($result["infoType"]))
     {
      if ($result["infoType"] =="B") 
      { // its a bin
       $binInfo=$result;
       $func="scanPart";
       $dispBin=$result["wb_location"];
       //$dispBin=$result["wb_zone"]
    	       //. "-" . sprintf("%02d",$result["wb_aisle"])
    	       //. "-" . sprintf("%02d",$result["wb_section"])
    	       //. "-" . $result["wb_level"];

       //if ($result["wb_subin"] > 0)
    	       //$dispBin . "-" .sprintf("%02d",$result["wb_subin"]);
      } // its a bin
     } // end infoType is set

   } // end isset theBin

if (isset($partNumber) and $partNumber <> "")
   {
    $result=procScan($partNumber,$comp);
    $lastScan=$partNumber;
    if (isset($result["infoType"]))
     {
      if ($result["infoType"] =="B") 
      { // its a bin
       $binInfo=$result;
       $func="scanPart";
      // $dispBin=$result["wb_zone"]
               //. "-" . sprintf("%02d",$result["wb_aisle"])
               //. "-" . sprintf("%02d",$result["wb_section"])
               //. "-" . $result["wb_level"];

       //if ($result["wb_subin"] > 0)
               //$dispBin . "-" .sprintf("%02d",$result["wb_subin"]);
       $theBin=$result["wb_location"];
       $dispBin=$theBin;
      } // its a bin
      if ($result["infoType"] == "P")
      { // itsa part
       if (isset($result["numRows"])) $nr=$result["numRows"];
       if (isset($result["choose"]) and $nr > 1)
       { // do choose part and break
         $mainSection=frmtChoosePart($result,$thisprogram);
         goto Display;
       } // do choose part and break
      else
       { // got 1 part
       $func="scanPart";
       $lastPart=$partNumber;
       $lastScan=$partNumber;
       $lastQty=1;
       $tc=$result["Result"]["alt_type_code"];
       if ($tc < 0) $lastQty=-$tc;
       if (isset($entQty) and $entQty <> $lastQty) $lastQty=$entQty;
       if (isset($result["Result"]["shadow_number"])) $shadow=$result["Result"]["shadow_number"]; else $shadow=0;
       if (isset($result["Result"]["p_l"])) $p_l=$result["Result"]["p_l"]; else $p_l="";
       if ($shadow > 0)
       { // record to store
    
        $tqavail=0; // total qty avail
        $tqalloc=0; // total qty alloc
        $bavail=0; // bin avail
        $balloc=0; // bin alloc
        if (isset($result["WhseQty"][$comp]))
        {
         $tqavail=$result["WhseQty"][$comp]["qty_avail"];
         $tqalloc=$result["WhseQty"][$comp]["qty_alloc"];
        }
echo "WhseLoc count: " . count($result["WhseLoc"]);
exit();
        if (isset($result["WhseLoc"]) && count($result["WhseLoc"]) > 0)
        { // whseloc isset
         foreach ($result["WhseLoc"] as $key=>$wl)
         {
//          if ($wl["whs_location"] == $theBin)
	    if ($wl["whs_location"] == trim($theBin)) {
          {
           $bavail=$wl["whs_qty"];
           $balloc=$wl["whs_alloc"];
          }
         } // end foreach whseloc
        } // whseloc isset
        $tmp=getLine($db,$ctrlNum,$shadow,$theBin);
        $btype="O";
        if ($result["WhseQty"][$comp]["primary_bin"] == $theBin) $btype="P";
        if ($result["WhseQty"][$comp]["primary_bin"] == "") $btype="P";
	$rec=array(
 "count_num"=>$ctrlNum,
 "count_line"=>$tmp["count_line"],
 "userId"=>$_SESSION["wms"]["UserID"],
 "whse_loc"=>$theBin,
 "bin_type"=>$btype,
 "shadow"=>$shadow,
 "qty"=>$lastQty,
 "uom"=>$result["Part"]["unit_of_measure"],
 "bin_avail"=>$bavail,
 "bin_alloc"=>$balloc,
 "qty_avail"=>$tqavail,
 "qty_alloc"=>$tqalloc,
 "line_status"=>0,
 "exists"=>$tmp["exists"]
);
/*
count_num       int not null,
count_line      int not null,
userId      int not null default 0,
whse_loc        varchar(18) not null default " ",
bin_type        char(1) not null, -- Primary, Overstock, etc
shadow  int not null,
qty     int not null,
uom char(3) not null,
bin_avail       int not null,
bin_alloc       int not null,
qty_avail       int not null,
qty_alloc       int not null,
line_status     smallint not null
*/
	$rc=updInv($db,$rec);
        
       } // record to store
//echo "<pre> from partNumber not empty";
//print_r($result);
//print_r($rec);
//exit;
       } // got 1 part
      } // if infotype = P
     } // end infoType is set

      if ($result["infoType"] == "NF")
      {
        $msg="Invalid Part Number or UPC";
        if (isset($theBin) and $theBin <> "")
        {
          $lastPart="";
          $lastScan=$partNumber;
          $rc=recordError($db,$ctrlNum,2,$theBin,$theBin,$partNumber,"","NOF",0);
//echo "<pre>";
//print_r($_REQUEST);
//echo "</pre>";
        } // end NF and valid Part
      } // end infotype = NF
   } // end isset partNumber

if (isset($B3) and $B3 == "ViewQty") $func="enterQty";

switch ($func)
{
 case "startInv":
 {
  if (isset($msg)) $msg="";
  if (isset($msgCancel)) $msg=$msgCancel;
  $color="light-blue";
  if ($msg <> "") $color="green";
  $mainSection=startScreen($msg,$color);
  break;
 } // end startInv

 case "scanBin":
 { // Display Scan Bin screen
  if (!isset($msg)) $msg="";
  $color="light-blue";
  if ($msg <> "") $color="green";
  if ($msg <> "" and substr($msg,0,7) == "Invalid") $color="red";
  if (isset($msgCancel)) $msg=$msgCancel;
  $mainSection=scanBin($msg,$color);
  break;
 } // End Display Scan screen

 case "scanPart":
 { // ask scan Part
  $color="light-blue";
  if ($dispBin <> "") $color="green";
  if ($msg <> "" and substr($msg,0,7) == "Invalid") $color="red";
  // add invalid part color if invalid
  if ($msg == "" and $dispBin <> "") $msg="Bin: {$dispBin}";
  if (!isset($p_l)) $p_l="";
  if ($lastPart <> "") $msg.=" Last Part#: {$p_l} {$lastPart}";
  $mainSection=askPart($theBin,$color,$msg);
  break;
 } // ask scan Part

 case "enterQty":
 {
  //if ($lastPart <> "") $msg="Part#: {$lastPart}";
  $color="blue";
  $mainSection=enterQty($lastPart,$color,$msg);
  break;
 } // end enterQty

} // end switch func

Display:
// Prepare the screen using cl_rf1
$pg=new displayRF;
$pg->viewport="1.0";
$pg->dispLogo=false;
$pg->Bootstrap=true;
if (isset($title)) $pg->title=$title;
if (isset($color)) $pg->color=$color; else $color="light-blue";
$ejs="";
if (isset($nh) and $nh > 0)
{
 $pg->noHeader=true;
}

if (!isset($otherScripts)) $otherScripts="";

// add any optional header javascript
$pg->jsh=<<<HTML
<script>
function openalt(url,nlns) {
        hgt=210 + (nlns * 25);
        var popup=window.open(url,"popup", "toolbar=no,left=0,top=125,status=yes,resizable=yes,scrollbars=yes,width=600,height=" + hgt );
 return(false);
     }
function doView(tote)
{
 var url="tcont.php?toteId=" + tote;
 openalt(url,10);
 return false;
}
</script>

HTML;
if (isset($js)) $pg->jsh.=$js;

// display the header section of the page
$pg->Display();
// display the Rest of page
$htm=<<<HTML
  {$mainSection}
  {$otherScripts}
 </body>
</html>

HTML;
echo $htm;

//any debug info needed
//echo "<pre>";
//print_r($w);


function frmtScreen($data,$thisprogram,$temPlate="generic1",$incFunction=true)
{
 $ret="";
 $parser = new parser;
 $parser->theme("en");
 $parser->config->show=false;
 $ret=$parser->parse($temPlate,$data);
 if ($incFunction)
 {
  $ret.=<<<HTML
<script>
function do_submit()
{
 document.{$data["formName"]}.submit();
}
</script>
HTML;
 }
 return $ret;

} // end frmtScreen


function setCustomButtons($flag="D")
{
 global $lastPart;
 // args D=Done, C=Cancel
 $w="done";
 $w1="Done";
 if ($flag == "C")
 {
  $w="cancel";
  $w1="Cancel";
 }

    $buttons=array(
    0 => Array(
            "btn_id" => "b1",
            "btn_name" => "B1",
            "btn_value" => "submit",
            "btn_onclick" => "document.form1.submit();",
            "btn_prompt" => "Submit"
        ),
    1 => Array(
            "btn_id" => "b3",
            "btn_name" => "B3",
            "btn_value" => "ViewQty",
            "btn_onclick" => "doQty({$lastPart}); return false;",
            "btn_prompt" => "Chg Qty"
        ),
    2 => Array(
            "btn_id" => "b2",
            "btn_name" => "B2",
            "btn_value" => $w,
            "btn_onclick" => "do_done();",
            "btn_prompt" => $w1 
        )
);
 if ($lastPart == "") unset($buttons[1]);
 return $buttons;

} // end setCustomButtons

function setStdButtons($DorC="D", $tc=false)
{
 // args D=Done, C=Cancel
 $w="done";
 $w1="Done";
 if ($DorC == "C")
 {
  $w="cancel";
  $w1="Cancel";
 }
    $buttons=array(
0=>array(
"btn_id"=>"b1",
"btn_name"=>"B1",
"btn_value"=>"submit",
"btn_onclick"=>"do_submit();",
"btn_prompt"=>"Submit"
),
1=>array(
"btn_id"=>"b2",
"btn_name"=>"B2",
"btn_value"=>$w,
"btn_onclick"=>"do_done();",
"btn_prompt"=>$w1
)
);
if ($tc)
{
 global $toteId;
 $b=array(
 0=>$buttons[0],
1=>array(
"btn_id"=>"b1",
"btn_name"=>"B1",
"btn_value"=>"View",
"btn_onclick" => "doView({$toteId}); return false;",
"btn_prompt"=>"View Contents"
),
 2=>$buttons[1]
);
 unset($buttons);
 $buttons="";
 foreach ($b as $b1)
 {
  $buttons.=<<<HTML
<button class="binbutton-small" id="{b1["btn_id"]}" name="{$b1["btn_name"]}" value="{$b1["btn_value"]}" onclick="{$b1["btn_onclick"]}">{$b1["btn_prompt"]}</button>

HTML;

 } // end foreach b
} // end tc is true
 return $buttons;
} // end setStdButtons

function askPart($theBin,$color="light-blue",$msg="")
{
 global $thisprogram;
 global $lastPart;
 global $lastScan;
 global $lastQty;
 global $savedQty;
 global $shadow;
 global $p_l;
 global $dispBin;
 global $comp;
 global $ctrlNum;
 global $nh;

 //if ($msg <> "") $color="red";

   if (!isset($shadow)) $shadow=0;
   if (!isset($p_l)) $p_l="";
    $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="scanPart">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="theBin" value="{$theBin}">
  <input type="hidden" name="shadow" value="{$shadow}">
  <input type="hidden" name="p_l" value="{$p_l}">
  <input type="hidden" name="lastPart" value="{$lastPart}">
  <input type="hidden" name="lastScan" value="{$lastScan}">
  <input type="hidden" name="lastQty" value="{$lastQty}">
  <input type="hidden" name="dispBin" value="{$dispBin}">
  <input type="hidden" name="ctrlNum" value="{$ctrlNum}">
  <input type="hidden" name="comp" value="{$comp}">
HTML;
   $fieldPrompt="Scan Part";
   if (trim($theBin) <> "") $fieldPrompt="Scan Part or New Bin";
   $fieldPlaceHolder="Scan";
   $fieldId="";
   $msg2="Scan a Part from Bin {$theBin}";
   $fieldTitle=" title=\"{$msg2}\"";
   $extra_js="";
   $buttons=setCustomButtons("C");
   if ($lastPart <> "") $buttons=setCustomButtons("C");
   $buttons[3]=$buttons[2];
   $buttons[2]=array(
    "btn_id" => "b4",
    "btn_name" => "B4",
    "btn_value" => "noUPC",
    "btn_onclick" => "document.form1.submit();",
    "btn_prompt" => "No UPC"
);
   $data=array("formName"=>"form1",
              "formAction"=>$thisprogram,
              "hiddens"=>$hiddens,
              "color"=>"w3-{$color}",
              "onChange"=>"do_submit();",
              "fieldType"=>"text",
              "fieldValue"=>"",
              "fieldPrompt"=>$fieldPrompt,
              "fieldPlaceHolder"=>$fieldPlaceHolder,
              "fieldName"=>"partNumber",
              "fieldId"=>$fieldId,
              "fieldTitle"=>$fieldTitle,
              "lastScan"=>"Last Scan: {$lastScan}",
              "msg"=>$msg,
              "msg2"=>$msg2,
              "buttons"=>$buttons,
              "function"=>""
    );
  $ret=frmtScreen($data,$thisprogram,"generic3");
  return $ret;


} // end askPart

function startScreen($msg,$color="blue",$override=false)
{
  global $thisprogram;
 global $nh;
 global $db;
 global $ctrlNum;
 global $PARTSRV;
 global $comp;

  $req=array("action"=>"getOpenInvBatches",
              "company"=>$comp
     );
     $ret=restSrv($PARTSRV,$req);
     $invBatches=(json_decode($ret,true));

 if ($msg <> "" and !$override) $color="red";

    $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="chooseType">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="ctrlNum" value="{$ctrlNum}">
  <input type="hidden" name="scanBin" value="">
HTML;
   $fieldPrompt="Please Choose";
   $fieldPlaceHolder="";
   $fieldId="";
   $msg2="";
   $fieldTitle="";
   $extra_js="";
   $buttons=setStdButtons("D");
   $data=array("formName"=>"form1",
              "formAction"=>$thisprogram,
              "hiddens"=>$hiddens,
              "color"=>"w3-{$color}",
              "onChange"=>"do_submit();",
              "fieldType"=>"text",
              "fieldValue"=>"",
              "fieldPrompt"=>$fieldPrompt,
              "fieldPlaceHolder"=>$fieldPlaceHolder,
              "fieldName"=>"invType",
              "fieldId"=>$fieldId,
              "fieldTitle"=>$fieldTitle,
              "curcounts"=>$invBatches,
              "msg"=>$msg,
              "msg2"=>$msg2,
              "buttons"=>$buttons,
              "function"=>""
    );
  $ret=frmtScreen($data,$thisprogram,"invStart");
  return $ret;


} // end startScreen

function scanBin($msg,$color="blue",$override=false)
{
 global $thisprogram;
 global $nh;
 global $ctrlNum;
 if ($msg <> "" and !$override) $color="red";

    $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="scanBin">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="ctrlNum" value="{$ctrlNum}">
  <input type="hidden" name="scanBin" value="">
HTML;
   $fieldPrompt="Scan Bin";
   $fieldPlaceHolder="Scan Bin to Inventory";
   $fieldId=" id=\"bin\"";
   $msg2="Scan Bin to Inventory";
   $fieldTitle=" title=\"{$msg2}\"";
   $extra_js="";
   $buttons=setStdButtons("D");

   $data=array("formName"=>"form1",
              "formAction"=>$thisprogram,
              "hiddens"=>$hiddens,
              "color"=>"w3-{$color}",
              "onChange"=>"do_submit();",
              "fieldType"=>"text",
              "fieldValue"=>"",
              "fieldPrompt"=>$fieldPrompt,
              "fieldPlaceHolder"=>$fieldPlaceHolder,
              "fieldName"=>"theBin",
              "fieldId"=>$fieldId,
              "fieldTitle"=>$fieldTitle,
              "msg"=>$msg,
              "msg2"=>$msg2,
              "buttons"=>$buttons,
              "function"=>""
    );
  $ret=frmtScreen($data,$thisprogram,"generic2");
  return $ret;
} // end scanBin

function procScan($searchStr,$comp)
{
 global $PARTSRV;

      $req=array("action"=>"findIt",
              "comp"=>$comp,
              "Search"=>$searchStr
     );
     $ret=restSrv($PARTSRV,$req);
     $result=(json_decode($ret,true));
 return $result;
} // end procScan

function enterQty($lastPart,$msg,$color="blue",$override=false)
{
 global $thisprogram;
 global $lastPart;
 global $lastQty;
 global $theBin;
 global $dispBin;
 global $ctrlNum;
 global $shadow;
 global $p_l;
 global $comp;
 global $nh;

   if (!isset($shadow)) $shadow=0;
   if (!isset($p_l)) $p_l="";
 //if ($msg <> "") $color="red";

 //if ($msg <> "" and !$override) $color="red";
  $color="yellow";
    $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="enterQty">
  <input type="hidden" name="nh" value="{$nh}">
  <input type="hidden" name="theBin" value="{$theBin}">
  <input type="hidden" name="ctrlNum" value="{$ctrlNum}">
  <input type="hidden" name="shadow" value="{$shadow}">
  <input type="hidden" name="p_l" value="{$p_l}">
  <input type="hidden" name="lastPart" value="{$lastPart}">
  <input type="hidden" name="lastQty" value="{$lastQty}">
  <input type="hidden" name="dispBin" value="{$dispBin}">
  <input type="hidden" name="comp" value="{$comp}">
HTML;


   $msg="Part # {$lastPart} ___ Bin: {$theBin}";
   $fieldPrompt="Enter Total Qty in this Bin";
   $fieldPlaceHolder="Enter Inventory Qty";
   $fieldId=" id=\"entQty\"";
   $msg2="Enter Inventory Qty";
   $fieldTitle=" title=\"{$msg2}\"";
   $extra_js="";
   $buttons=setStdButtons("C");

   $data=array("formName"=>"form1",
              "formAction"=>$thisprogram,
              "hiddens"=>$hiddens,
              "color"=>"w3-{$color}",
              "onChange"=>"",
              "fieldType"=>"number",
              "fieldValue"=>"{$lastQty}",
              "fieldPrompt"=>$fieldPrompt,
              "fieldPlaceHolder"=>$fieldPlaceHolder,
              "fieldName"=>"entQty",
              "fieldId"=>$fieldId,
              "fieldTitle"=>$fieldTitle,
              "msg"=>$msg,
              "msg2"=>$msg2,
              "buttons"=>$buttons,
              "function"=>""
    );
  $ret=frmtScreen($data,$thisprogram,"generic2");
  return $ret;
} // end enterQty

function getCtrl($comp)
{
 global $PARTSRV;
 $req=array("action"=>"getControlNum",
              "ctrlComp"=>$comp,
              "ctrlKey"=>"PHYSINV"
     );
     $ret=restSrv($PARTSRV,$req);
     $ctrl=(json_decode($ret,true));
     unset($ret);
     $ret=0;
     if (isset($ctrl["controlNum"])) $ret=$ctrl["controlNum"];

     return $ret;
} // end getCtrl

function getLine($db,$ctrlNum,$shadow,$bin)
{
 $ret=array("count_line"=>0, "exists"=>0);

 $SQL=<<<SQL
select count_line from INV_SCAN
where count_num = {$ctrlNum}
and shadow = {$shadow}
and whse_loc = "{$bin}"

SQL;
 $rc=getOneField($db,$SQL,"count_line");
 if ($rc == "")
 { // shadow not found
  $SQL=<<<SQL
  select (IFNULL(max(count_line),0) + 1) as count_line
  from INV_SCAN
  where count_num = {$ctrlNum}

SQL;
   $rc=getOneField($db,$SQL,"count_line");
 } // shadow not found
 else $ret["exists"]=1;
 if ($rc <> "") $ret["count_line"]=$rc;
 return $ret;
} // end getLine

function getOneField($db,$SQL,$fname)
{
  $ret="";
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $ret=$db->f($fname);
     }
     $i++;
   } // while i < numrows
 return $ret;

} // end getOneField

function updInv($db,$rec)
{
  global $qtyOverride;
 /*
count_num       int not null,
count_line      int not null,
userId      int not null default 0,
whse_loc        varchar(18) not null default " ",
bin_type        char(1) not null, -- Primary, Overstock, etc
shadow  int not null,
qty     int not null,
uom char(3) not null,
bin_avail       int not null,
bin_alloc       int not null,
qty_avail       int not null,
qty_alloc       int not null,
line_status     smallint not null
*/
 $setQty="    qty = qty + {$rec["qty"]}";
 // this may cause problems because it will override the existing qty
 if ($qtyOverride) $setQty="    qty = {$rec["qty"]}";
 if ($rec["exists"] > 0)
 { //update
   $SQL=<<<SQL
update INV_SCAN
set qty_avail = {$rec["qty_avail"]},
    qty_alloc = {$rec["qty_alloc"]},
    bin_avail = {$rec["bin_avail"]},
    bin_alloc = {$rec["bin_alloc"]},
{$setQty}
where count_num = {$rec["count_num"]}
and count_line = {$rec["count_line"]}
SQL;
 } //update
 else
 { // add
   $SQL=<<<SQL
insert into INV_SCAN
(count_num,
count_line,
userId,
whse_loc,
bin_type,
shadow,
qty,
uom,
bin_avail,
bin_alloc,
qty_avail,
qty_alloc,
line_status)
values (
{$rec["count_num"]},
{$rec["count_line"]},
{$rec["userId"]},
"{$rec["whse_loc"]}",
"{$rec["bin_type"]}",
{$rec["shadow"]},
{$rec["qty"]},
"{$rec["uom"]}",
{$rec["bin_avail"]},
{$rec["bin_alloc"]},
{$rec["qty_avail"]},
{$rec["qty_alloc"]},
{$rec["line_status"]}
)

SQL;
 } // add
//echo "<pre>{$SQL}</pre>";
 $ret=$db->Update($SQL);
 return $ret;
} // end updInv

function addBatch($db,$countNum,$comp,$user,$stat,$type)
{
 $reason="Random Count by Part";
 if ($type == 3) $reason="Random Count by Bin";

 $SQL=<<<SQL
 insert into INV_BATCH
 ( count_num, company, create_by, reason, create_date, due_date, count_status, count_type,count_status)
 values (
{$countNum},
{$comp},
{$user},
"{$reason}",
NOW(),
NOW() + INTERVAL 1 DAY,
{$stat},
{$type},
1
)

SQL;

 $ret=$db->Update($SQL);
 return $ret;

} // end addBatch
function recordError($db,$ctrlNum,$typ,$theBin,$theBin,$partNumber,$pl,$pn,$qty)
{
$SQL=<<<SQL
insert into INV_ERROR
(count_num, ex_type, bin, upc, p_l, part_number, qty)
values ( {$ctrlNum},{$typ},"{$theBin}","{$partNumber}","{$pl}","{$pn}",{$qty})

SQL;
 $ret=$db->Update($SQL);
 return $ret;
} // end recordError


function frmtChoosePart($part,$thisprogram)
{
 global $_REQUEST;
 $hiddens="";
 foreach (array_keys($_REQUEST) as $w)
 { 
  if ($w <> "func" and $w <> "B1" and $w <> "partNumber") 
  {
   $val=$_REQUEST[$w];
   if ($w=="shadow") $val="";
   $hiddens.=<<<HTML
      <input type="hidden" name="{$w}" id="{$w}" value="{$val}">

HTML;
  }
 }
 
 $cnt=$part["numRows"];
 $upc="";
 $detail="";
 $htm=<<<HTML
 <div class="w3-clear"></div>
  <div class="w3-half">
   <div class="panel panel-default">
    <div class="panel-heading">
     <div class="row">
      <div class="col-md-6">
       <h3 class="panel-title">Found {$cnt} Parts matching "{$upc}"</h3>
      </div>
     </div>
    </div>
    <div class="panel-body">
     <div class="table-responsive">
      <form name="form2" action="{$thisprogram}" method="get">
      <input type="hidden" name="func" value="choosePart">
 {$hiddens}
      <input type="hidden" name="partNumber" value="">
      <table class="table table-bordered table-striped">
       <tr>
        <td width="1%" class="FieldCaptionTD">&nbsp;</td>
        <td width="3%" class="FieldCaptionTD">P/L</td>
        <td width="10%" class="FieldCaptionTD">Part Number</td>
        <td width="25%" class="FieldCaptionTD">Part Desc</td>
        <td align="right" width="10%" class="FieldCaptionTD">Avail</td>
       </tr>
_DETAIL_
      </table>
      </form>
     </div>
    </div>
   </div>
  </div>
 </div>
<br />
<script>
function do_sel(shadow)
{
 document.form2.partNumber.value='.' + shadow;
 document.form2.submit();
}
function clearSearch()
{
 document.form1.partNumber.value="";
 windowClose();
 document.form1.submit();
}
</script>
HTML;
  if (count($part["choose"]) > 0)
 {
  foreach($part["choose"] as $rec=>$l)
  {
   $cls="";
   $t="Click here to select Part Number: {$l["p_l"]} {$l["part_number"]}";
   if ($l["qty_avail"] > 0) $cls=" class=\"bg-success\"";
   $detail.=<<<HTML
       <tr onclick="do_sel({$l["shadow_number"]});">
        <td title="{$t}"><input type="checkbox" name="UPCs[]" value="{$l["shadow_number"]}"></td>
        <td>{$l["p_l"]}</td>
        <td>{$l["part_number"]}</td>
        <td>{$l["part_desc"]}</td>
        <td align="right"{$cls}>{$l["qty_avail"]}</td>
       </tr>

HTML;
  } // end foreach part
 } // end choose count > 0
 $htm=str_replace("_DETAIL_",$detail,$htm);
 return $htm;
} // end frmtChoosePart
?>
