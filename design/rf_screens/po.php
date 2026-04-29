<?php

/*
 initial scale size should be set on device type

*/

$assets="/nwms/assets";
$themes="/nwms/Themes";
$title="Receiving";
$scale="1.10";
$jsh="";
$hdr=<<<HTML
<!DOCTYPE html>
<html>
 <title>{$title}</title>
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale={$scale}, width=device-width, user-scalable=yes" />

  <link rel="stylesheet" href="{$assets}/css/wdi3.css">
 <link rel="stylesheet" href="{$assets}/css/font-awesome.min.css">
 <link rel="stylesheet" href="{$themes}/Multipads/Style.css">
 <link href="/jq/bootstrap.min.css" rel="stylesheet">
{$jsh} 
 <style>
html,body,h1,h2,h3,h4,h5 {font-family: "Raleway", sans-serif}
.binbutton {
    background-color: #2196F3;
    border: none;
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
    background-color: #2196F3;
}

label {
 font-size: 1.2em;
}
strong {
 font-size: 1.2em;
}
</style>

</head>

 <body class="w3-light-grey" >
<!-- !PAGE CONTENT! -->

HTML;

$color="green";
$body=<<<HTML
  <div class="w3-main" style="margin-left:8px;margin-top:2px;">

   <!-- Header -->
    <div class="w3-half w3-row-padding w3-medium" style="padding-right:12px">
   <header class="w3-container w3-{$color}" style="padding-top:2px">
     <h3>
<b>{$title}</b></h3>
<span id="sw"></span>
 </div>
</div>
     <form name="form1" action="/nwms/rf/recv_po.php" method="get">
  <input type="hidden" name="vendor" value="WIX">
  <input type="hidden" name="func" value="scanBin">
  <input type="hidden" name="shadow" value="87630">
  <input type="hidden" name="lookPO" value="2">
  <input type="hidden" name="comp" value="1">
  <input type="hidden" name="UPC" value="24006">
  <input type="hidden" name="partUOM" value="EA">
  <input type="hidden" name="pkgUOM" value="CS">
  <input type="hidden" name="pgkQty" value="12">
  <input type="hidden" name="uomDesc" value="<strong> CS of 12 = 12 EA</strong>">
  <input type="hidden" name="tqty" value="1">

  <div class="w3-row-padding w3-medium w3-margin-bottom">
    <div class="w3-half">
      <div class="w3-container w3-blue">
       <span class="w3-clear">
        <label>Receipt Type</label>
        <select class="w3-white" onchange="do_cprompt(this.value);" name="rcvType" placeholder="Select Type">
         <option value="P">Purchase Order</option>
         <option value="A">ASN</option>
         <option value="R">Customer Return</option>
         <option value="T">Transfer</option>
         <option value="U">Unexpected Receipt</option>
        </select>
       </span>
       <br>
       <span class="w3-clear">
        <label id="tPrompt">PO #(s)</label>
<input type="number" min="0" max="99999" class="w3-white" value="1" name="qtyRecvd" onchange="recalc_qty(this.value,12);">
<img border="0" id="srchIcon" src="/nwms/images/search_list.png" width="24" height="24" title="Search for Purchase Order by Vendor" onclick="document.location.href='posearch.php';">
</span>
<br>
        <div class="w3-clear">
                <label>Scan Bin</label>
<input type="text" class="w3-white" onchange="do_bin();" value=" " name="scaninput" placeholder="Enter Bin or Pack Id...">
<br>
<br>

</div>
      </div>
    </div>
  </div>
 </form>

HTML;

$fkeys=<<<HTML
  <div class="w3-row-padding w3-medium w3-margin-bottom" style="margin-left:4px;">
 <table>
   <tr>
    <td colspan="5"><input class="binbutton" type="button" name="clrprt" value="Clear" onclick="do_resetp();"></td>    <td><input class="binbutton" type="button" name="nobtn" value="No UPC" onclick="do_noupc();"></td>    <td><input class="binbutton" type="button" name="logoff" value="Log Off" onclick="do_logoff();"></td>   </tr>
  </table>
 </div>
HTML;

$jsb=<<<HTML
<script>
function do_cprompt(typ)
{
 var prm="PO";
 var sprm="Search for Purchase Order by Vendor";
 var lprm="posearch.php";
 var srch=document.getElementById('srchIcon');
 srch.style.display="";
 if (typ == 'P') 
 {
  prm="PO #(s)";
  sprm="Search for Purchase Order # by Vendor";
  lprm="rvendsrch.php";
 }
 if (typ == 'R') 
 {
  prm="Return #";
  sprm="Search for Return # by Customer";
  lprm="rcustsrch.php";
 }
 if (typ == 'A') 
 {
  prm="Packing Slip #";
  sprm="Search for ASN # by Vendor or PO#";
  lprm="rasnsrch.php";
 }
 if (typ == 'T') 
 {
  prm="Transfer #";
  sprm="Search for Transfer # by Store or Order#";
  lprm="rtrnsrch.php";
 }
 if (typ == 'U') 
 {
  prm="Document #";
  sprm="";
  lprm="#";
  document.getElementById('srchIcon').style.display="none";
 }
 document.getElementById('tPrompt').innerHTML=prm;
 srch.title=sprm;
 srch.setAttribute('onclick','document.location.href=\'' + lprm + '\';');
}

function recalc_qty(qtyrec,pkgqty)
{
 var tq=(qtyrec * pkgqty);
 document.form1.tqty.value=tq;
 var extq=document.form1.uomDesc.value;
 document.getElementById('extQty').innerHTML=extq.replace("_tqty_",tq);
}

if (typeof document.form1.func !== 'undefined')
{
 if (document.form1.func.value == 'vendor')
  {
   document.form1.scaninput.focus();
   document.form1.scaninput.click();
  } 
 else document.form1.scaninput.focus();
}
else
if (typeof document.form1.scaninput !== 'undefined') { document.form1.scaninput.focus(); }

function do_bin()
{
 document.form1.submit();
}
function do_reset()
{
 document.form1.scaninput.style.display='none';
 document.form1.scaninput.value="ClEaR";
 document.form1.submit();
}
function do_resetp()
{
 document.form1.scaninput.style.display='none';
 document.form1.scaninput.value="newPart";
 document.form1.submit();
}
function do_noupc()
{
 document.form1.scaninput.style.display='none';
 document.form1.scaninput.value="NoUPC";
 document.form1.submit();
}
function chk_sel()
{
 document.getElementById('B1').disabled=true;
 var ele = document.getElementsByName('POs[]');
 for (var i = 0; i < ele.length; i++) {
  if (ele[i].checked) document.getElementById('B1').disabled=false;
}
}

</script>

HTML;


$end=<<<HTML
 </body>
</html>

HTML;

$htm=<<<HTML
{$hdr}
{$body}
{$fkeys}
{$jsb}
{$end}

HTML;
echo $htm;
