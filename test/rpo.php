<?php
$msg="";
$msg2="";
$htm=<<<HTML
<!DOCTYPE html>
<html>
 <head>
 <title>Receive PO(s)</title>
 <meta name="robots" content="noindex">
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.10, width=device-width, user-scalable=yes" />
 <script>
  window.name="recv_po";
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
 
 <script src="/jq/jquery-1.12.4.js" type="text/javascript"></script>
<script src="/jq/shortcut.js" type="text/javascript"></script>
<script>
shortcut.add("F1",function() {
        do_reset();
});
//shortcut.add("return",function() {
        //return false ;
//});
</script>

</head>

 <body class="w3-light-grey" >
<!-- !PAGE CONTENT! -->
<div class="topnav w3-blue" id="rfTopnav">
<a href="#"><strong>Receive PO(s)</strong></a>
<a href="#">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</a>
 <a href="javascript:do_review(124);">Review</a>
 <a href="javascript:do_complete(124);">Complete</a>
 <a href="/wms/webmenu.php">Exit</a>
 <a href="javascript:void(0);" class="icon" onclick="menuClick()">
<img border="0" src="/wms/images/menu_grey.png">
 </a>
</div>

     
     

<script>
function menuClick() {
  var x = document.getElementById("rfTopnav");
  if (x.className === "topnav") {
    x.className += " responsive";
  } else {
    x.className = "topnav";
  }
}
</script>

HTML;
$body=<<<HTML
<div class="col-md-16">
<div class="panel-body">
<div class="table-responsive">
 <form name="form1" action="rpo.php" method="get">
  <input type="hidden" name="func" value="vendor">
  <input type="hidden" name="vendor" id="vendor" value="">
  <input type="hidden" name="thisprogram" value="/wms/rf/recv_po.php">
  <input type="hidden" name="numberPOs" id="numberPOs" value="1">
  <div class="w3-quarter">
  <table role="table" class="table table-bordered table-striped">
   <thead role="rowgroup">
    <tr role="row">
     <td colspan="2">{$msg}</td>
    </tr>
   </thead>
   <tr role="row">
    <td class="FieldCaptionTD" >Receiving Type</td>
    <td><select class="w3-white" onchange="chg_prompt(this);" name="recvType" placeholder="Select Type">
  <option value="1">Purchase Order</option>
  <option value="2">ASN</option>
  <option value="3">Transfer</option>
  <option value="4">Customer Return</option>
   <option value="5">Special Order</option>
 </select>
    </td>
   </tr>
   <tr>
    <td class="FieldCaptionTD" >Receive To</td>
    <td>
     <input type="radio" id="rT1" name="recvTo" value="a" checked>
     <label for "rT1">Tote, Cart or Pallet</label>
     <br>
     <input type="radio" id="rT2" name="recvTo" value="b">
     <label for "rT2">Direct to Bin</label>
    </td>
   <tr>
     <td class="FieldCaptionTD" >Purchase Order #</td>
    <td>
     <table style="overflow:auto;">
      <tr>
       <td>
        <input type="text" name="poNumber" value="" onchange="validatePO(this);">
       </td>
       <td>
        <a href="#" onclick="add_more();"><img src="../images/add_more.png" width="32px" height="32px" border="0" title="Add More"/></a>
       </td>
       <td>
        <a href="#" onclick="srchVendor()"><img src="../images/vendsrch.png" width="32px" height="32px" border="0" title="Search by Vendor"/></a>
       </td>
      </tr>
     </table>
    </td>
   </tr>
   <tr>
    <td colspan="2">
     <span id="theMessage" style="word-wrap: normal; font-weight: bold; font-size: large; text-align: cput;">{$msg2}</span>
    </td>
   </tr>
   <tr>
    <td colspan="2">
     <button class="binbutton" id="B1" name="B1" onclick="document.form1.submit();">Submit</button>
    </td>
   </tr>
  </table>
 </form>
</div>
</div>
</div>

  <script>
 if (document.form1.func.value == 'vendor')
  {
   if (typeof document.form1.scaninput !== 'undefined') 
    { 
     document.form1.scaninput.focus(); 
     document.form1.scaninput.click();
    }
   else
   if (typeof document.form1.poNumber !== 'undefined') 
    { 
     document.form1.poNumber.focus(); 
    }
  } 
 else 
 {
   if (typeof document.form1.scaninput !== 'undefined') { document.form1.scaninput.focus(); }
   else
   if (typeof document.form1.poNumber !== 'undefined') { document.form1.poNumber.focus(); }
 }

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
function do_complete()
{
 document.form1.scaninput.style.display='none';
 document.form1.scaninput.value="complete";
 document.form1.submit();
}
function do_review(rcpt)
{
 document.form1.scaninput.style.display='none';
 document.form1.action="rcpt_review.php?rcpt=" + rcpt;
 document.form1.scaninput.value="review";
 document.form1.submit();
}
function chg_prompt(pType)
{
 var prm = pType.options[pType.selectedIndex].text;
 document.getElementById('typeLabel').innerHTML=prm + ' #';
}
function add_more()
{
  document.form1.func.value="addMore";
  document.form1.submit();
 //addFields(2);
 //return true ;
}
function addFields(numAdd)
{
    // get the current number of inputs
    var number = document.getElementById("numberPOs").value;
    var toAdd = parseInt(number) + parseInt(numAdd) + 1;
    var w;
    var w1;
    // Get the element where the inputs will be added to
    var morePOs = document.getElementById("morePOs");
    // Remove every children it had before
    while (morePOs.hasChildNodes()) {
    morePOs.removeChild(morePOs.lastChild);
    }
    for (i=1;i<toAdd;i++){
    // Append a node with a random text
     morePOs.appendChild(document.createTextNode("Purchase Order " + (parseInt(i)) + "  "));
     // Create an <input> element, set its type and name attributes
     var input = document.createElement("input");
     w="poNumber" + i;     
     input.type = "text";
     input.name = w;
     input.id = w;
     morePOs.appendChild(input);
     w1="validatePO(" + w + ");";
     //input.onchange=validatePO( input.name ); 
     input.setAttribute('onChange','validatePO(' + w + ');');
     // Append a line break
     morePOs.appendChild(document.createElement("br"));
    }
    morePOs.appendChild(document.createElement("br"));
    document.getElementById("numberPOs").value=i;
alert(morePOs.innerHTML);
}

function validatePO(fld)
{
 var po=fld.value;
 var result;
 var v=document.getElementById('vendor');
 var vendor=v.value;
 var params = "&po=" + po + "&vend=" + vendor;
 var url="http://10.2.1.121//wms/rf/checkPO.php";

 if (window.XMLHttpRequest) {// code for IE7+, Firefox, Chrome, Opera, Safari
        Http = new XMLHttpRequest();
    }
    else {// code for IE6, IE5
        Http = new ActiveXObject("Microsoft.XMLHTTP");
    }
  Http.onreadystatechange = function () {
        if (Http.readyState == 4 && Http.status == 200) {
            // accessing to parent scope`s variable
            result = Http.responseText;
            callback(result);
        }
    }

 Http.open("POST",url,true);
 Http.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
 Http.send(params);

 function callback (data){
     var result = data;
     //alert(result)
     var msg="Vendor: " + result;
     if (vendor !== "" && vendor !== result)
      {
       msg=result + " is not the same Vendor, last PO was vendor: " + vendor;
       fld.value="";
       document.getElementById("theMessage").innerHTML = msg
       document.getElementById("mWindow").className = "w3-container w3-red w3-padding-8";
       fld.focus();
       return false;
      }
    else if (result == "0") {
       msg="PO " + po + " is Not on File";
       fld.value="";
       document.getElementById("theMessage").innerHTML = msg
       document.getElementById("mWindow").className = "w3-container w3-red w3-padding-8";
       fld.focus();
       return false;
    }
    else
     {
      document.getElementById("theMessage").innerHTML = msg
      document.getElementById("mWindow").className = "w3-container w3-blue w3-padding-8";
      document.form1.func.value="addedPO";
      v.value=vendor;
      return true;
     }
   }

} // end validatePO

function srchVendor()
{
  //document.form1.action="vendSrch.php";
  document.form1.func.value="vendSrch";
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

  
</body>
</html>

HTML;
echo $htm;
echo $body;
