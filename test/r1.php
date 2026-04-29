
   <form name="form1" action="/wms/rf/recv_po.php" method="get">
  <input type="hidden" name="thisprogram" value="/wms/rf/recv_po.php">
  <input type="hidden" name="vendor" value="">
  <input type="hidden" name="func" value="scanBin">
  <input type="hidden" name="ts" value="1662995279">
  <input type="hidden" name="msg2" value="">
  <input type="hidden" name="shadow" value="89014">
  <input type="hidden" name="lookPO" value="2">
  <input type="hidden" name="comp" value="1">
  <input type="hidden" name="UPC" value="46302">
  <input type="hidden" name="PPL" value="WIX">
  <input type="hidden" name="PPN" value="46302">
  <input type="hidden" name="PPD" value="Air Filter">
  <input type="hidden" name="partUOM" value="EA">
  <input type="hidden" name="pkgUOM" value="EA">
  <input type="hidden" name="pkgQty" value="1">
  <input type="hidden" name="uomDesc" value="1 EA">
  <input type="hidden" name="tqty" value="1">
  <input type="hidden" name="prefZone" value="A|02">

  <div class="w3-row-padding w3-medium w3-margin-bottom">
    <div class="w3-half">
      <div class="w3-container w3-green">
      <div class="w3-green">
              <br>
      <div>
<span class="w3-clear">
<strong>WIX 46302</strong>
&nbsp;Air Filter</span>
<br>
<span class="w3-clear">
        <label>Qty</label>
<input type="number" min="0" max="99999" class="w3-white" value="1" name="qtyRecvd" onchange="recalc_qty(this.value,1);">
<span id="extQty" name="extQty">EA</span>
<div style="font-weight: 900;font-size: 65px;position: relative; right: 0px;">A 02</div>
Preferred Zone-Aisle: <strong>A-02</strong>
</span>
<br>        <div class="w3-clear">
                <label>Scan Bin</label>
<input type="text" class="w3-white" onchange="do_bin();" value=" " name="scaninput" placeholder="Enter Bin or Tote...">
<br>
<br>
     
        </div>
      </div>
    </div>
  </div>
    <input class="binbutton" type="button" value="Cancel" onclick="do_resetp();"></td>
 </form>

<script>
function recalc_qty(qtyrec,pkgqty)
{
 var tq=(qtyrec * pkgqty);
 document.form1.tqty.value=tq;
 var extq=document.form1.uomDesc.value;
 document.getElementById('extQty').innerHTML=extq.replace("_tqty_",tq);
}
</script>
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
function do_resetpo()
{
 document.form1.poNumber.value="";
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
 var url="http://192.168.10.126//wms/rf/checkPO.php";
 document.getElementById("validPO").value = "";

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
       document.getElementById("validPO").value = "red";
       fld.focus();
       return false;
      }
    else if (result == "0") {
       msg="PO " + po + " is Not on File";
       fld.value="";
       document.getElementById("theMessage").innerHTML = msg
       document.getElementById("mWindow").className = "w3-container w3-red w3-padding-8";
       document.getElementById("validPO").value = "red";
       fld.focus();
       return false;
    }
    else
     {
      document.getElementById("theMessage").innerHTML = msg
      document.getElementById("mWindow").className = "w3-container w3-green w3-padding-8";
      document.getElementById("validPO").value = "green";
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
function chk_seltr(x)
{
  var ele = document.getElementsByName('POs[]');
  var i=x.rowIndex - 1;
  if (ele[i].checked == false)
  {
   ele[i].checked = true;
  }
 else
  {
   ele[i].checked = false;
  }
  chk_sel();
}
</script>

