<?php

// stockchk.php -- Stock Check a Pat and retrieve all inventory and location
// 03/03/22 dse initial
/*TODO
display tote info,
do an ITEMPULLSelect from $pr for the shadow
possible move the TOTESElect to the same instead of always getting it in chkPart
*/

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
require_once("{$wmsInclude}/cl_rf2.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/db_main.php");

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
if (isset($scaninput) and $scaninput <> "")
{
 if (isset($shadow)) $scaninput=".{$shadow}";
 $db=new WMS_DB;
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
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="do_binl()" title="Lookup Parts by Bin">Lookup by Bin</button>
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

  } // part NOT, inform user and re-enter part

}
else
{ // no scaninput
 $ext_js="";
  $title.=<<<HTML
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="do_binl()" title="Lookup Parts by Bin">Lookup by Bin</button>
HTML;
  $hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="scanPart">
  <input type="hidden" name="lastfunc" value="">
HTML;
  $fieldPrompt="Part Number";
  $fieldPlaceHolder="Scan or enter Part";
  $fieldId=" id=\"partnum\"";
  $fieldTitle=" title=\"Scan or Enter Part Number\"";
  $extra_js="";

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
<script src="/jq/shortcut.js" type="text/javascript"></script>
<script>
 function do_binl()
 {
  document.location.href="bincheck.php";
 }
function clearSearch()
{
 document.form1.scaninput.value="";
 document.form1.submit();
}
</script>
<style>
.myRed
{
color:#fff!important;
background-color:#ff7777!important
}
</style>
HTML;
$pg->jsh=$js;
if ($msg <> "") $pg->msg=$msg;
if ($msgcolor <> "")
{
 $pg->color=$msgcolor;
}
$funcs=array(
  0=>array("fkey"=>"",
          "prompt"=>"Clear",
          "name"=>"srClr",
          "onClick"=>"clearSearch();",
          "value"=>"srClr",
          "title"=>"Bin Check another Bin"
  ),
  1=>array("fkey"=>"F1",
          "prompt"=>"Lookup by Bin",
          "name"=>"srClr",
          "onClick"=>"do_binl();",
          "value"=>"srClr",
          "title"=>"Lookup Parts by Bin"
  )
);
$pg->bldFooter($funcs);
$pg->body=<<<HTML
  {$mainSection}
  {$otherScripts}

HTML;

//echo "<pre>";
//print_r($_REQUEST);
//echo "</pre>";
$pg->Display();

//Rest of page
$htm=<<<HTML
 </body>
</html>

HTML;
echo $htm;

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
 global $Totes;
 global $ItemPull;
 $color="green";
 $i=$part["comp"];
 $hiddens=<<<HTML
      <input type="hidden" name="scaninput" value="">
HTML;
 $qa=$part["WhseQty"][$i]["qty_avail"];
 $qal=$part["WhseQty"][$i]["qty_alloc"];
 $htm=<<<HTML
 <div class="w3-clear"></div>
 <div class="w3-half">
 <form name="form1" action="{$thisprogram}" method="get">
{$hiddens}
        <div class="panel-body">
         <div class="table-responsive">
          <table class="table table-bordered table-striped">
           <tr>
            <td colspan="2"><strong>{$part["Part"]["part_desc"]}</strong></td>
            <td>
             <table width="100%">
              <tr>
               <td align="right">Avail</td>
               <td align="right"><strong>{$qa}</strong></td>
               <td align="right">OnPick</td>
               <td align="right"><strong>{$qal}</strong></td>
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
 </form>
</div>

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
            <td class="FieldCaptionTD">Bin</td>
            <td align="right" class="FieldCaptionTD">Qty</td>
            <td class="FieldCaptionTD">UOM</td>
           </tr>

HTML;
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
   $detail.=<<<HTML
           <tr>
            <td{$tdt}>{$btype}{$l["whs_location"]}</td>
            <td align="right">{$l["whs_qty"]}</td>
            <td>{$l["whs_uom"]}</td>
           </tr>
HTML;
  } // end foreach whseLoc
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
function clearSearch()
{
 document.form1.scaninput.value="";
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
