<?php

$htm=<<<HTML
<!DOCTYPE html>
<html>
 <head>
 <title><strong>WIX 24027</strong>
&nbsp;
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="clearSearch()" title="Clear All">Clear</button></title>
 <meta name="robots" content="noindex">
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.10, width=device-width, user-scalable=yes" />
 <script>
  window.name="partmove";
 </script>

  <link rel="stylesheet" href="/wms/assets/css/wdi3.css">
 <link rel="stylesheet" href="/wms/assets/css/font-awesome.min.css">
 <link rel="stylesheet" href="/wms/Themes/Multipads/Style.css">
 <link href="/jq/bootstrap.min.css" rel="stylesheet">
 <link rel="stylesheet" href="/wms/assets/css/wms.css">
 <style>
 .menuI {
  position: absolute;
  right:0;
 }
 </style>
 
 <script>
 function plusMinus(fld,flag)
 {
  var qty=document.getElementById(fld);
  if (flag > 0) qty.value++;
  else qty.value--;
  return true;
 }
</script>
<style>
input,
textarea {
  border: 1px solid #eeeeee;
  box-sizing: border-box;
  margin: 0;
  outline: none;
  padding: 10px;
}

input[type="button"] {
  -webkit-appearance: button;
  cursor: pointer;
}

input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
}

.input-group {
  clear: both;
  margin: 5px 0;
  position: relative;
}

.input-group input[type='button'] {
  background-color: #eeeeee;
  min-width: 38px;
  width: auto;
  transition: all 300ms ease;
}

.input-group .button-minus,
.input-group .button-plus {
  font-weight: bold;
  height: 38px;
  padding: 0;
  width: 38px;
  position: relative;
}

.input-group .quantity-field {
  position: relative;
  color: black;
  height: 38px;
  left: -6px;
  text-align: center;
  width: 62px;
  display: inline-block;
  font-size: 13px;
  margin: 0 0 5px;
  resize: vertical;
}

.button-plus {
  left: -13px;
}

input[type="number"] {
  -moz-appearance: textfield;
  -webkit-appearance: none;
}
</style>
<script>
function clearSearch()
{
 document.form1.scaninput.value="";
 document.form1.clear.value="cLear";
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
</head>

 <body class="w3-light-grey" >
<!-- !PAGE CONTENT! -->
<header class="w3-container w3-light-blue" style="border-radius: 5px;padding-top:4px;padding-bottom:8px;">
 <table width="98%" class="topnav1 z-blue">
  <tr>
   <td nowrap width="25%">
     <span><b><span id="pageTitle"><strong>WIX 24027</strong>
&nbsp;
<button class="btn btn-primary btn-xs" name="srClr" id="srClr" onclick="clearSearch()" title="Clear All">Clear</button></span></b>
   </td>
     <div style='float:right;'>
      <div style='position: fixed; top:1px;'>
           <a class="menuI" title="Menu" href="/wms/webmenu.php"><img border="0" src="/wms/images/menu_grey.png"></a>

      </div>
     </div>

  </tr>
 </table>
</header>

    
 <form name="form1" action="partmove.php" method="get">
  <input type="hidden" name="func" id="func" value="scanPart">
  <input type="hidden" name="ctrl" id="ctrl" value="3">
  <input type="hidden" name="clear" value="">
  <input type="hidden" name="func" value="choosePart">
  <input type="hidden" name="args[iLevel]" value="0000">
  <input type="hidden" name="args[shadow]" value="87638">
  <input type="hidden" name="args[partNumber]" value="WIX 24027">
  <input type="hidden" name="args[qty]" value="1">
  <input type="hidden" name="args[sourceBin]" value="A-06-03-D">
  <input type="hidden" name="args[WhseLoc][0]" value="A-06-03-D">
  <input type="hidden" name="args[LocQty][0]" value="7">

  <div class="w3-row-padding w3-margin-bottom">
   <div class="w3-half">
    <div class="w3-container w3-green">
     <span class="w3-green"><br></span>
     <div class="w3-clear"></div>
     <div class="row">
    </div>
     </div>
    </div>
   </div>
     <div class="row w3-row-padding w3-half">
     <div class="panel-body">
      <table class="table table-bordered table-striped">
       <tr>
        <th width="25%" class="Alt3DataTD">Move From</th>
        <td class="Alt4DataTD">A-06-03-D</td>
       </tr>
       <tr>
        <th width="25%" class="Alt3DataTD">Part To Move</th>
        <td class="Alt4DataTD">WIX 24027</td>
       </tr>
       <tr>
        <th width="25%" class="Alt3DataTD">Qty</th>
        <td>
   <div class="input-group">
    <label class="wmslabel" for="quantity" style="vertical-align: middle;" ></label>
    <input type="button" value="-" class="button-minus w3-red" onclick="plusMinus('Qty',0);" data-field="quantity">
    <input type="number" step="1" max="" value="1" id="Qty" name="quantity" class="quantity-field">
    <input type="button" value="+" class="button-plus w3-green" onclick="plusMinus('Qty',1);" data-field="quantity">
   </div>
</td>
       </tr>
       <tr>
        <th width="25%" class="FieldCaptionTD">Move To</th>
        <td class="AltDataTD"> <input type="hidden" id="inputMask" name="inputMask" value="3">
 <div class="w3-clear"></div>
      <input type="text" class="w3-white" onchange="do_bin();" value="" name="scaninput" placeholder="Scan To, Bin or Tote" id="scaninput" title="Scan To, Bin or Tote">
     </div>
</td>
       </tr>
      </table>
    </div>
    </div>
 </form>

<script>
 document.form1.scaninput.focus();

function do_bin()
{
 document.form1.submit();
}
</script>

   <div class="w3-half">
        <div class="panel-body">
         <div class="table-responsive">
          <table class="table table-bordered table-striped">
           <tr>
            <td colspan="3" class="FormSubHeaderFont">WIX 24027</td>
           </tr>
           <tr>
            <td>
             <table width="60%">
              <tr>
               <tr>
                <td class="FieldCaptionTD" align="left">Description</td>
                <td class="FieldCaptionTD" align="right">Avail</td>
                <td class="FieldCaptionTD" align="right">On Pick</td>
               </tr>
               <tr>
                <td>Fuel Filter</td>
                <td align="right">7</td>
                <td align="right">0</td>
               </tr>
              </tr>
             </table>
            </td>
           </tr>
           <tr>
            <td>
          <table width="100%" class="table table-bordered table-striped">
           <tr>
            <td class="FieldCaptionTD">Bin</td>
            <td align="right" class="FieldCaptionTD">Qty</td>
            <td class="FieldCaptionTD">UOM</td>
           </tr>
           <tr>
            <td title="This is the Primary Bin">*&nbsp;A-06-03-D</td>
            <td align="right">7</td>
            <td>EA</td>
           </tr>
          </table>
 
            </td>
           </tr>
          </table>

         </div>
        </div>
      <br>
</div>

  
  <style>
.collapsible {
  background-color: #87CEEB!important;
  color: white;
  cursor: pointer;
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

  
  
 </body>
</html>
HTML;
echo $htm;
?>
