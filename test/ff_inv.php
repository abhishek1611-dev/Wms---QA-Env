<?php

// ff_inv.php -- Stock Check with inventory adjustment 
// for fixing screwed up records
// 10/30/24 dse initial
/*TODO
 add log and logit in change mode

*/


session_start();

//echo "<pre>";
//print_r($_REQUEST);
//echo "</pre>";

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
require_once("{$wmsInclude}/cl_rf1.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/date_functions.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");

$RESTSRV="http://{$wmsIp}{$wmsServer}/STOCKVW.php";

$db=new WMS_DB;
// Application Specific Variables -------------------------------------
$comp=$wmsDefComp;
$temPlate="scanpart";
$title="Stock Check";
$panelTitle="Part";
//$SRVPHP="{$wmsServer}/COMPANY_srv.php";
//$DRPSRV="{$wmsServer}/dropdowns.php";
// end application specific variables ---------------------------------

$msg="";
$msgcolor="";
$js="";


if (isset($B1) and $B1 == "Change")
{
 $updPH=false;
 $uf="";
 $comma="set";
 if ($oldQty <> $newAvail) 
 {
  $uf.="{$comma} qty_avail = {$newAvail}";
  $comma=",";
  $updPH=true;
 }
 if ($oldPick <> $newOnPick) $uf.="{$comma} qty_alloc = {$newOnPick}";
 if ($uf <> "") 
 {
 $SQL=<<<SQL
  update WHSEQTY {$uf}
  where ms_shadow = {$shadow}
  
SQL;
  $uom="";
  $bin="";
   //echo $SQL;
  $db->Update($SQL);
 } // end uf <> ""
 $whs=json_decode(urldecode($whseLoc),true);
 if (count($whs) > 0 )
 {
  foreach ($whs as $rec=>$l)
  {
   $bqty=$l["whs_qty"];
   $balloc=$l["whs_alloc"];
   $bin=$l["whs_location"];
   $uom=$l["whs_uom"];
   $uf="";
   $comma="set";
   // if ($newWqty[$rec] <> $bqty or $newWalloc[$rec] <> $l["whs_alloc"])
   if ($newWqty[$rec] <> $bqty)
   {
    $uf="{$comma} whs_qty = {$newWqty[$rec]}";
    $comma=",";
   }
   if ($newWalloc[$rec] <> $l["whs_alloc"]) $uf.="{$comma} whs_alloc = {$newWalloc[$rec]}";
   if ($uf <> "")
   {
    $SQL=<<<SQL
update WHSELOC {$uf}
where whs_shadow = {$shadow}
 and whs_location = "{$l["whs_location"]}"

SQL;
//echo $SQL;
  $db->Update($SQL);
   } // end uf <> ""
  } // end foreach whs
 } // end cout whs > 0
if ($updPH)
 { // update parthist with qty_avail changes
  $diff=($oldQty- $newAvail);
  $item=array(
	"ord_num"=>0,
	"shadow"=>$shadow,
	"uom"=>$uom,
	"whse_floc"=>"Corr",
	"whse_tloc"=>$bin,
	"qty_avail"=>$oldQty,
	"qty_ship"=>$diff,
	"inv_code"=>0
      );
  $host_id="Manual";
  $ext_ref="Correction";
  $type="FIX";
  $source="";
  $theUser=$_SESSION["wms"]["UserID"];
  $rc=writeParthist($db,$item,$comp,$host_id,$ext_ref,$type,$source,$theUser);

 } // update parthist with qty_avail changes
 $func="Clear";

//TEMP
//exit;
} // end Change

if (!isset($func)) $func="";
if ($func == "Clear")
 {
  unset($shadow);
  unset($oldQty);
  unset($oldPick);
  unset($newAvail);
  unset($newOnPick);
  unset($whseLoc);
  unset($newWqty);
  unset($newWalloc);
 }

if (isset($scaninput) and $scaninput <> "")
{
 if (isset($shadow)) $scaninput=".{$shadow}";
 $pr=new PARTS;
 $pnum=trim(strtoupper($scaninput));
 $parts=$pr->chkPart($pnum,1);
 $numParts=$parts["status"];
 if ($numParts == 1)
  { // display part info
   $shadow=$parts["Part"]["shadow_number"];
   $Totes=$pr->TOTESelect($shadow,$comp);
   $ItemPull=$pr->ITEMPULLSelect($shadow,$comp);
    $title=<<<HTML
<strong>{$parts["Part"]["p_l"]} {$parts["Part"]["part_number"]}</strong>
&nbsp;
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="clearSearch()" title="Stock Check antoher Part Number">Clear</button>
HTML;
    $js.=<<<HTML
<script src="/jq/shortcut.js" type="text/javascript"></script>
<script>
shortcut.add("return",function() {
  document.getElementById('srClr').click();
});
</script>

HTML;
    $mainSection=frmtPartInfo($parts,$thisprogram);
 //echo "<pre>";
 //print_r($parts);
 //exit;
  } // display part info
 else if ($numParts > 1)
  { // parts > 1, display choose
    $title=<<<HTML
<strong>Please Choose</strong>
&nbsp;
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="clearSearch()" title="Stock Check another Part Number">Clear</button>
HTML;
    $js.=<<<HTML
<script src="/jq/shortcut.js" type="text/javascript"></script>
<script>
shortcut.add("return",function() {
  document.getElementById('srClr').click();
});
</script>

HTML;

    $mainSection=frmtChoosePart($parts,$thisprogram);
 //echo "<pre>";
 //print_r($parts);
 //exit;
  } // parts > 1, display choose
 else if ($numParts < 1)
  { // part NOT, inform user and re-enter part
  $msg="Invalid Part: {$pnum} not found";
  $title.=<<<HTML
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="clearSearch()" title="Stock Check antoher Part Number">Clear</button>
HTML;
  $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="scanPart">
  <input type="hidden" name="lastfunc" value="">
HTML;
  $data=array("formName"=>"form1",
            "formAction"=>$thisprogram,
            "hiddens"=>$hiddens,
            "color"=>"myRed",
            "onChange"=>"do_bin();",
            "fieldType"=>"text",
            "fieldValue"=>"",
            "fieldPrompt"=>"Part Number",
            "fieldPlaceHolder"=>"Scan or enter Part",
            "fieldName"=>"scaninput",
            "fieldId"=>" id=\"partnum\"",
            "fieldTitle"=>" title=\"Scan or Enter Part Number\""
  );
   $mainSection=frmtPartScan($data,$thisprogram);
   if (isset($playsound) and $playsound > 0) $mainSection.=<<<HTML
<audio controls autoplay hidden>
  <source src="{$wmsAssets}/sounds/psycho.wav" type="audio/wav">
</audio>
HTML;

   $mainSection.=<<<HTML
<script>
 function do_binl()
 {
  document.location.href="bincheck.php";
 }
</script>
HTML;

  } // part NOT, inform user and re-enter part

}
else
{ // no scaninput
 $ext_js="";
  $title.=<<<HTML
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="clearSearch()" title="Stock Check antoher Part Number">Clear</button>
HTML;
  $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="scanPart">
  <input type="hidden" name="lastfunc" value="">
HTML;
  $fieldPrompt="Part Number";
  $fieldPlaceHolder="Scan or enter Part";
  $fieldId=" id=\"partnum\"";
  $fieldTitle=" title=\"Scan or Enter Part Number\"";
  $extra_js=<<<HTML
<script>
 function do_binl()
 {
  document.location.href="bincheck.php";
 }
</script>
HTML;

  $data=array("formName"=>"form1",
            "formAction"=>$thisprogram,
            "hiddens"=>$hiddens,
            "color"=>"w3-blue",
            "onChange"=>"do_bin();",
            "fieldType"=>"text",
            "fieldValue"=>"",
            "fieldPrompt"=>$fieldPrompt,
            "fieldPlaceHolder"=>$fieldPlaceHolder,
            "fieldName"=>"scaninput",
            "fieldId"=>$fieldId,
            "fieldTitle"=>$fieldTitle
  );
  $mainSection=frmtPartScan($data,$thisprogram);
  $mainSection.=$extra_js;
} // no scaninput

//Read the vue app script from the js directory ************
//$conf=array( "extension"=>'js', "theme"=>'js');
//$data=array("SRVPHP"=>"{$SRVPHP}","DRPSRV"=>"{$DRPSRV}");
//$vueAppScript=$parser->parse($temPlate,$data,$conf);
$otherScripts="";
if (isset($Totes) and count($Totes) > 0)
{
 $otherScripts=<<<HTML
<style>
.collapsible {
  background-color: #87CEEB!important;
  color: white;
  cursor: pointer;
  padding: 18px;
  width: 100%;
  border: none;
  text-align: left;
  outline: none;
  font-size: 15px;
}

.active, .collapsible:hover {
  background-color: #555;
}

.collapsible:after {
  content: '+';
  color: white;
  font-weight: bold;
  float: right;
  margin-left: 5px;
}

.active:after {
  content: "";
}

.content {
  padding: 0 18px;
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.2s ease-out;
  background-color: #f1f1f1;
}
</style>
  <script>
var coll = document.getElementsByClassName("collapsible");
var i;

for (i = 0; i < coll.length; i++) {
  coll[i].addEventListener("click", function() {
    this.classList.toggle("active");
    var content = this.nextElementSibling;
    if (content.style.maxHeight){
      content.style.maxHeight = null;
    } else {
      content.style.maxHeight = content.scrollHeight + "px";
    }
  });
}
</script>

HTML;
} // end totes are set and count > 0

//******************************************************

//Display Header
$pg=new displayRF;
$pg->viewport="1.10";
$pg->dispLogo=false;
$pg->title=$title;
$js.=<<<HTML
<style>
.myRed
{
color:#fff!important;
background-color:#ff7777!important
}
</style>
<script>
function clearSearch()
{
 document.form1.scaninput.value="";
 document.form1.func.value="Clear";
 document.form1.submit();
}
</script>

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
if (isset($shadow) and $shadow > 0) $rc=dParthist($db,$shadow,$comp);

function frmtPartScan($data,$thisprogram)
{
 $ret="";
 $temPlate="scanpart";
 $parser = new parser;
 $parser->theme("en");
 $parser->config->show=false;
 $ret=$parser->parse($temPlate,$data);
 $ret.=<<<HTML
<script>
function do_bin()
{
 document.{$data["formName"]}.submit();
}
</script>
HTML;

 return $ret;

} // end frmtPartScan

function frmtPartInfo($part,$thisprogram)
{
 global $comp;
 global $Totes;
 global $ItemPull;
 $color="green";
 $i=$part["comp"];
 $shadow=$part["Part"]["shadow_number"];
 $qa=$part["WhseQty"][$i]["qty_avail"];
 $qal=$part["WhseQty"][$i]["qty_alloc"];
 $hiddens=<<<HTML
      <input type="hidden" name="scaninput" value="">
      <input type="hidden" name="func" value="">
      <input type="hidden" name="lastfunc" value="">
      <input type="hidden" name="shadow" value="{$shadow}">
      <input type="hidden" name="comp" value="{$comp}">
      <input type="hidden" name="oldQty" value="{$qa}">
      <input type="hidden" name="oldPick" value="{$qal}">
HTML;
 $htm=<<<HTML
 <div class="w3-clear"></div>
 <div class="w3-half">
 <form name="form1" action="{$thisprogram}" method="get">
{$hiddens}
        <div class="panel-body">
         <div class="table-responsive">
          <table class="table table-bordered table-striped">
           <tr>
            <td colspan="6"><strong>{$part["Part"]["part_desc"]}</strong></td>
            <td>
             <table width="100%">
              <tr>
               <td align="right">Avail</td>
               <td align="right"><strong>{$qa}</strong></td>
               <td align="right"><input type="number" name="newAvail" value="{$qa}"></td>
               <td align="right">OnPick</td>
               <td align="right"><strong>{$qal}</strong></td>
               <td align="right"><input type="number" name="newOnPick" value="{$qal}"></td>
              </tr>
             </table>
            </td>
           </tr>
_DETAIL_ 
          </table>
_EXTRA_
         </div>
        </div>
      <br>
<input type="submit" name="B1" value="Change">
 </form>
</div>
<script>
//function clearSearch()
//{
 //document.form1.scaninput.value="";
 //document.form1.func.value="Clear";
 //document.form1.submit();
//}
</script>
HTML;
 $detail=<<<HTML
           <tr>
            <td colspan="3" class="btn-warning"><strong>There are no Bins assigned to this Part</strong></td>
           </tr>
HTML;
 if (count($part["WhseLoc"]) > 0)
 {
  $detail=<<<HTML
           <tr>
            <td width="20%"class="FieldCaptionTD">Bin</td>
            <td width="10%"align="right" class="FieldCaptionTD">Qty</td>
            <td width="10%"align="right" class="FieldCaptionTD">onPick</td>
            <td width="10%"align="right" class="FieldCaptionTD">NewQty</td>
            <td width="10%"align="right" class="FieldCaptionTD">NewonPick</td>
            <td width="40%"class="FieldCaptionTD">UOM</td>
           </tr>

HTML;
  $whs=urlencode(json_encode($part["WhseLoc"]));
  $detail.=<<<HTML
        <input type="hidden" name="whseLoc" value="{$whs}">
HTML;
  $tOnPick=0;
  $tBQty=0;
  foreach($part["WhseLoc"] as $rec=>$l)
  {
   $tdt="";
   $btype=$l["whs_code"];
   if ($btype == "P")
   {
    $btype="*&nbsp;";
    $tdt=" title=\"This is the Primary Bin\"";
   }
   else $btype="&nbsp;&nbsp;";
   $tBQty=$tBQty + $l["whs_qty"];
   $tOnPick=$tOnPick + $l["whs_alloc"];
   $detail.=<<<HTML
           <tr>
            <td{$tdt}>{$btype}{$l["whs_location"]}</td>
            <td align="right">{$l["whs_qty"]}</td>
            <td align="right">{$l["whs_alloc"]}</td>
            <td align="right"><input type="number" name="newWqty[{$rec}]" value="{$l["whs_qty"]}"></td>
            <td align="right"><input type="number" name="newWalloc[{$rec}]" value="{$l["whs_alloc"]}"></td>
            <td>{$l["whs_uom"]}</td>
           </tr>
HTML;
  } // end foreach whseLoc
  $mm="";
  if ($qa <> $tBQty) $mm.="Avail <> BinAvail off: ";
  if ($qal <> $tOnPick) $mm.="onPick <> BinOnPick off";
  $mcls="AltDataTD";
  if (strlen($mm) > 0) $mcls="Alt2DataTD";
 $detail.=<<<HTML
<tr>
            <td colspan="1" class="AltDataTD" align="right"><strong>Total</strong></td>
            <td colspan="1" class="AltDataTD" align="right"><strong>{$tBQty}</strong></td>
            <td colspan="1" class="AltDataTD" align="right"><strong>{$tOnPick}</strong></td>
            <td colspan="3" class="{$mcls}">{$mm}</td>
           </tr>


HTML;
 } // end count whseLoc > 0
 $htm=str_replace("_DETAIL_",$detail,$htm);
 $EXTRA="";
 if (count($Totes) > 0)
 {
  $EXTRA.=<<<HTML
        <div class="collapsible">
        <span class="FormSubHeaderFont">Totes</span>
        </div>
         <div class="content">
          <table class="table table-bordered table-striped">
           <tr>
            <td class="FieldCaptionTD">Tote</td>
            <td class="FieldCaptionTD">Type</td>
            <td class="FieldCaptionTD">Ref</td>
            <td class="FieldCaptionTD">Location</td>
            <td align="right" class="FieldCaptionTD">Qty</td>
            <td class="FieldCaptionTD">UOM</td>
           </tr>

HTML;
   $tqty=0;
   foreach($Totes as $t=>$d)
   {
    if (isset($d["HostId"])) $x=$d["HostId"]; else $x=$d["tote_ref"];
    $EXTRA.=<<<HTML
           <tr>
            <td>{$t}</td>
            <td>{$d["tote_type"]}</td>
            <td>{$x}</td>
            <td align="center">{$d["tote_location"]}</td>
            <td align="right">{$d["tote_qty"]}</td>
            <td>{$d["tote_uom"]}</td>
           </tr>

HTML;
    $tqty=$tqty + $d["tote_qty"];
   } // end foreach Totes
  $EXTRA.=<<<HTML
           <tr>
            <td colspan="3" class="AltDataTD" align="right"><strong>Total</strong></td>
            <td colspan="2" class="AltDataTD" align="right"><strong>{$tqty}</strong></td>
            <td class="AltDataTD">&nbsp;</td>
           </tr>
          </table>
         </div>

HTML;
 } // end count Totes
 if (count($ItemPull) > 0)
 {
  $EXTRA.=<<<HTML
      <br>
      <div class="collapsible">
        <span class="FormSubHeaderFont">Pick Tickets</span>
        </div>
         <div class="content">
          <table class="table table-bordered table-striped">
           <tr>
            <td class="FieldCaptionTD">Order</td>
            <td class="FieldCaptionTD">Zone</td>
            <td class="FieldCaptionTD">Location</td>
            <td align="right" class="FieldCaptionTD">Qty</td>
            <td align="right" class="FieldCaptionTD">Picked</td>
            <td align="right" class="FieldCaptionTD">Verified</td>
           </tr>

HTML;
   $pqty=0;
   $tqty=0;
   $vqty=0;
   foreach($ItemPull as $t=>$d)
   {
    $EXTRA.=<<<HTML
           <tr>
            <td>{$d["host_order_num"]}</td>
            <td>{$d["zone"]}</td>
            <td align="center">{$d["whse_loc"]}</td>
            <td align="right">{$d["qtytopick"]}</td>
            <td align="right">{$d["qty_picked"]}</td>
            <td align="right">{$d["qty_verified"]}</td>
           </tr>

HTML;
    $pqty=$pqty + $d["qtytopick"];
    $tqty=$tqty + $d["qty_picked"];
    $vqty=$vqty + $d["qty_verified"];
   } // end foreach ItemPull
  $EXTRA.=<<<HTML
           <tr>
            <td colspan="3" class="AltDataTD" align="right"><strong>Total</strong></td>
            <td class="AltDataTD" align="right"><strong>{$pqty}</strong></td>
            <td class="AltDataTD" align="right"><strong>{$tqty}</strong></td>
            <td class="AltDataTD" align="right"><strong>{$vqty}</strong></td>
           </tr>
          </table>
         </div>

HTML;
 } // end count ItemPull
 $htm=str_replace("_EXTRA_",$EXTRA,$htm);
 return $htm;
} // end frmtPartInfo
function frmtChoosePart($part,$thisprogram)
{
 $hiddens="";
 $cnt=$part["numRows"];
 $upc=$part["upc"];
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
      <form name="form1" action="{$thisprogram}" method="get">
      <input type="hidden" name="func" value="choosePart">
      <input type="hidden" name="upc" value="{$upc}">
      <input type="hidden" name="comp" value="{$part["comp"]}">
      <input type="hidden" name="scaninput" value="{$upc}">
      <input type="hidden" name="shadow" value="">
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
 document.form1.shadow.value=shadow;
 document.form1.submit();
}
//function clearSearch()
//{
 //document.form1.scaninput.value="";
 //document.form1.submit();
//}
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

function dParthist($db,$shadow,$comp)
{
global $RESTSRV;

$fieldmap=array(
"paud_type" => "Type",
"userName" => "User",
"paud_date" => "Date",
"paud_source" => "Cust/Op",
"paud_ref" => "Ref#",
"paud_floc" => "From Loc",
"paud_tloc" => "To Loc",
"p_l" => "P/L",
"part_number" => "Part Number",
"part_desc" => "Desc",
"paud_qty" => "Qty",
"paud_prev_qty" => "PrvQty",
"paud_ref" => "Ref#",
"paud_ext_ref" => "PO/ExtRef",
"paud_qty_core" => "CoreQty",
"paud_qty_def" => "DefQty",
"paud_id" => "",
"shadow_number" => ""
);

$fcomp=$comp;
$tcomp=$comp;
if ($comp == 0)
{
$fcomp=1;
$tcomp=9999;
}
$esrc="%";
$ebin="%";
$pl="%";
$po="%";
$ptype="%";
$ref="%";
$ept="%";
if ($esrc=="") $src="%"; else $src=$esrc;
if ($ebin=="") $bin=""; else $bin=$ebin;
$partnum="";

$startrec=1;
$numrecs=25;
$req=array(
"action"=>"fetchAll",
"company"=>$fcomp,
"startRec"=>$startrec,
"numRows"=>$numrecs,
"shadow_number"=>$shadow,
"pl"=>$pl, // add to server
"paudType"=>$ptype,
"src"=>$src, // add to server
"bin"=>$bin, 
"extref"=>$po,
"transId"=>$ref
);


$SQL=<<<SQL
exec mp_stockvw4 @paud_fcomp={$fcomp},
		 @paud_tcomp={$tcomp} ,
                 @paud_src="{$src}",
                 @paud_shdw={$shadow},
                 @paud_typ= "{$ptype}",
                 @start_rec={$startrec},
                 @numrecs={$numrecs},
                 @pl = "{$pl}",
                 @po="{$po}",
                 @ref="{$ref}"

SQL;
$svarray=array();
$ok=false;

if ($shadow <> "NULL") $ok=true;
if ($ok)
{
//echo "<pre>{$SQL}\n</pre>";
//exit;
$rc=restSrv($RESTSRV,$req);
$svData=(json_decode($rc,true));
if (isset($svData["rowData"]) and $svData["rowData"] > 0) $svarray=$svData["rowData"];
//echo "<pre>";
//print_r($svData);
//exit;

} // end $ok

$htm_sv=<<<HTML
<table width="90%" class="table table-bordered table-striped overflow-auto">
 <tr>
<input type="hidden" name="startrec"  value="{$startrec}">
<input type="hidden" name="numrecs"   value="{$numrecs}">
<input type="hidden" name="comp"     value="{$comp}">
<input type="hidden" name="esrc"      value="{$src}">
<input type="hidden" name="epl"       value="{$pl}">
<input type="hidden" name="partnum"   value="{$partnum}">
<input type="hidden" name="epo"       value="{$po}">
<input type="hidden" name="eref"       value="{$ref}">
<input type="hidden" name="ept"       value="{$ept}">
<input type="hidden" name="shadow"    value="{$shadow}">

HTML;
foreach ($fieldmap as $fld=>$hding)
{
 if ($hding <> "")
 {
 $htm_sv.=<<<HTML
  <td align="center" class="FieldCaptionTD">{$hding}</td>
  
HTML;
 } // end heading <> ""
} // end foreach fieldmap
$htm_sv.=<<<HTML
 </tr>

HTML;
if (count($svarray) > 0) foreach ($svarray as $row=>$data)
{
$htm_sv.=<<<HTML
 <tr>

HTML;
setlocale(LC_MONETARY, 'en_US');
 foreach ($fieldmap as $fld=>$hding)
 {
   $ref_href="";
   $refend="";
  if ($fld=="paud_ref")
  {
   $o=$data["paud_id"];
         if ($o > 0)
         { // o > 0
         $t=$data["paud_type"];
         if ($t=="I" or $t == "C" or $t == "T")
          { // it's an order
            $ref_href=<<<HTML
          <a href="/pdf/dbinv2pdf.php?o_number={$o}" target="_blank">
HTML;
            $refend="</a>";
          } // it's an order
         if ($t=="P" or $t == "R" or $t == "D" or $t == "B")
          { // it's an order
// /Bluejay/DRECPTS_list.php?hrp_number={$o}
            $ref_href=<<<HTML
          <a href="/Bluejay/recving/hrecvr.php?hrp_number={$o}&shadow={$data["paud_shadow"]}" target="_blank">
HTML;
            $refend="</a>";
          } //  o > 0
       //if PO, I think this it it;


         } // o > 0, we have a order or po number
  } // end fld = paud_ref

 if ($hding <> "")
  {
   $alg="";
   $value=$data[$fld];
   $t=$data["paud_type"];
   switch ($fld)
   {
	case "paud_type":
	case "paud_source":
	case "paud_ref":
	case "p_l":
	case "paud_floc":
	case "paud_tloc":
	case "part_number":
	case "part_desc":
	case "paud_ext_ref":
	case "paud_linetype":
	case "userName":
         $alg=' align="left"';
         break;
	case "paud_date":
         $alg=' align="left"';
         $value=trim(eur_to_usa($value,true));
         break;
	case "paud_price":
	case "paud_core_price":
         $alg=' align="right"';
         //$value=money_format('%.2n', $value);
         //$value=sprintf('%01.2f', $value);
         $value=number_format($value,2);
         if (floatval($value) == 0.00) $value=" ";
         break;
        case "paud_id":
	 $o=$data["paud_id"];
         if ($o > 0)
         {
         if ($t=="I" or $t == "C" or $t == "T")
          { // it's an order
            $ref_href=<<<HTML
          <a href="/pdf/dbinv2pdf.php?o_number={$o}" framname="invoice">
HTML;
            $refend="</a>";
          } // it's an order
         } // o > 0, we have a order or po number
         
        default:
         $alg=' align="right"';
         break;
   } // end switch fld
   $cls="";
   if ($t == "C") $cls="Alt2DataTD";
   if ($t == "D") $cls="AltDataTD";
   if ($t == "ADJ") $cls="Alt2DataTD";
   if ($t == "L") $cls="Alt3DataTD";
   if ($t == "PUT") $cls="Alt8ataTD";
   if ($t == "PIC") $cls="Alt5DataTD";
   if ($t == "RCV") $cls="Alt4DataTD";
   if ($t == "RCS") $cls="Alt4DataTD";
   if ($t == "B") $cls="Alt4DataTD";
   $tdTitle="";
   if ($data["paud_inv_code"] == "-")
   {
    $cls="wms-sand"; // non inventory
    $tdTitle="title=\"Information only, inventory was not adjusted in this transaction.\" ";
   }
   $htm_sv.=<<<HTML
    <td {$tdTitle}nowrap {$alg} class="{$cls}">{$ref_href}{$value}{$refend}</td>

HTML;
  } // end hding <> ""
 } // end foreach fieldmap#2
} // end foreach svarray
//Make page nav
$prev="";
if ($startrec>1)
{
 $prec=intval(($startrec) - $numrecs);
 if ($prec < 1) $prec=1;
 $prev=<<<HTML
 <a href="javascript:setnext({$prec})">< Prev</a>

HTML;
} // add prev page
$first="";
if ($startrec > 1) $first=<<<HTML
 <a href="javascript:setnext(1);"><< First</a>

HTML;
$next=$startrec + $numrecs;
$htm_sv.=<<<HTML
   </tr>
  </table>
HTML;

$htm_nav=<<<HTML
<table>
<tr>
<td>{$first}</td>
<td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
<td>{$prev}</td>
<td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
<td><a href="javascript:setnext({$next})">Next ></a></td>
 </tr>
</table>
</form>
HTML;
//echo $htm;
//echo $htm_div;
if ($ok)
{
  echo $htm_sv;
  echo $htm_nav;
}

} // end dParthist

function writeParthist($db,$item,$comp,$host_id,$ext_ref,$type,$source,$theUser)
{
 global $DEBUG;
 global $logfile;
/* CREATE PROCEDURE wp_addPartHist(
                            IN shadow     int,
                            IN company    smallint,
                            IN psource      char(  10 ),
                            IN host_id   char(  20 ),
                            IN ext_ref  char( 20 ),
                            IN trans_type char(  3 ),
                            IN qty_mdse   int,
                            IN uom char(  3 ),
                            IN bin  varchar(18),
                            IN inv_code  char(  1 ),
                            IN mdse_price numeric (10,3),
                            IN core_price numeric (10,3),
                            IN qty_core   smallint,
                            IN qty_def smallint )
*/
  $today=$db->dbDate();
  $inv_code=$item["inv_code"];
  $qty=$item["qty_ship"];
  $qty_core=0;
  $qty_def=0;
  if (intval($inv_code) == 1)
  { // core
   $qty_code=$item["qty_ship"];
   $qty=0;
  }  // core
  if (intval($inv_code) == 2)
  { // defect
   $qty_def=$item["qty_ship"];
   $qty=0;
  }  // defect
//  if ($qty == 0 or is_null($qty)) 
  $SQL=<<<SQL
   INSERT INTO PARTHIST
         ( paud_id,                     -- order#       receiver#
           paud_shadow,
           paud_company,
           paud_date,
           paud_source,                 -- cust#        vendor          oper
           paud_user,
           paud_ref,                    -- invoice#     po#
           paud_ext_ref,                -- cust po#     vendor invc#
           paud_type,
           paud_qty,
           paud_uom,
           paud_floc,
           paud_tloc,
           paud_prev_qty,
           paud_inv_code,
           paud_price,
           paud_core_price,
           paud_qty_core,
           paud_qty_def )
        VALUES
         ( {$item["ord_num"]},
           {$item["shadow"]},
           {$comp},
           "{$today}",
           "{$source}",
           {$theUser},
           "{$host_id}",
           "{$ext_ref}",
           "{$type}",
           {$qty},
           "{$item["uom"]}",
           "{$item["whse_floc"]}",
           "{$item["whse_tloc"]}",
           {$item["qty_avail"]},
           "{$inv_code}",
           0.00,
           0.00,
           {$qty_core},
           {$qty_def} );

SQL;

   $rc=array();

//echo $SQL;
  //if ($DEBUG) echo "SQL:\n{$SQL}";
 //Start Transaction
 $rc["start"]=$db->startTrans();
 // do transaction
 $rc["trans"]=$db->updTrans($SQL);
 // commit or Rollback Transaction
 $rc["end"]=$db->endTrans($rc["trans"]);
// return 0;
 return $rc["trans"];

} // end writeParthist
?>
