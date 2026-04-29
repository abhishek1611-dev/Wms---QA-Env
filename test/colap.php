<!DOCTYPE html>
<html>
 <head>
 <title>Pallet/Tote Move</title>
 <meta name="robots" content="noindex">
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.0, width=device-width, user-scalable=yes" />
 <script>
  window.name="putaway";
 </script>

  <link rel="stylesheet" href="/wms/assets/css/wdi3.css">
 <link rel="stylesheet" href="/wms/assets/css/font-awesome.min.css">
 <link rel="stylesheet" href="/wms/Themes/Multipads/Style.css">
 <link rel="stylesheet" href="/wms/assets/css/wms.css">
 <style>
 .menuI {
  position: absolute;
  right:0;
 }
 </style>
 
 <script>
function openalt(url,nlns) {
alert(url);
        hgt=210 + (nlns * 25);
        var popup=window.open(url,"popup", "toolbar=no,left=125,top=125,status=yes,resizable=yes,scrollbars=yes,width=750,height=" + hgt );
 return(false);
     }
</script>

</head>

 <body class="w3-light-grey" >
<!-- !PAGE CONTENT! -->
<div class="topnav w3-green" id="rfTopnav">
<a href="#"><strong>Pallet/Tote Move</strong></a>
<a href="#">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</a>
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

  
  
  
  
 <form name="form1" action="putaway.php" method="get">
  <input type="hidden" name="func" id="func" value="putBin">
  <input type="hidden" name="nh" value="0">
  <input type="hidden" name="toteId" value="144">
  <input type="hidden" name="wmspo" value="1014">
  <input type="hidden" name="hostpo" value="99705">
  <input type="hidden" name="shadow" value="89286">
  <div class="w3-row-padding w3-margin-bottom">
    <div class="w3-half">
     <div class="container w3-green w3-padding-8">
     <div class="w3-white">
      <div class="w3-padding-8 FormHeaderFont">
</div>
        <span class="w3-green"><br></span>
        <div class="clear"></div>
      <div class="row">
       <div class="col-75">
        <table style="position:relative;left: 6px;" class="table table-bordered table-striped">
         <tr>
          <td class="FieldCaptionTD" colspan="2" align="left" nowrap>Part Number</td>
          <td class="FieldCaptionTD" align="right" nowrap>Qty In Tote</td>
          <td class="FieldCaptionTD" align="right" nowrap>UOM Qty</td>
          <td class="FieldCaptionTD" colspan="1" align="left" nowrap>Description</td>
         </tr>
         <tr>
          <td colspan="2" align="left" nowrap>WIX 51064</td>
          <td align="right" nowrap>3</td>
          <td align="right" nowrap>1</td>
          <td class="w3-white" colspan="1" align="left" nowrap>Oil Filter</td>
         </tr>
         <tr>
          <td colspan="5" class="w3-white">

          <div class="collapsible">
           <span class="wmsBold">Primary Bin  B-04-12-B&nbsp;&nbsp;&nbsp;&nbsp;</span>
          </div>

           <div class="content">
            <div class="row">
             <span class="wmsBold">Other Bins</span>
            </div>
            <div class="row">
             <span class="wmsBold">A1</span>
            </div>
            <div class="row">
             <span class="wmsBold">A2</span>
            </div>
           </div>


          </td>
         <tr>
          <td colspan="5" class="w3-white">&nbsp;</td>
         </tr>
         <tr>
          <td class="FieldCaptionTD" align="left" width="10%">Scan Bin B-04-12-B</td>
          <td class="w3-white" colspan="4" align="left" width="10%">
           <input name="bin" type="text" class="w3-white" onchange="do_submit();" value="" placeholder="Scan Bin" title="Scan the Bin to put this item into">
          </td>
         </tr>
         <tr>
          <td colspan="5" class="w3-white">&nbsp;</td>
         </tr>

         <tr>
          <td colspan="5">

           <button class="binbutton-small" id="b1" name="B1" value="submit" onclick="do_submit();">Submit</button>

           <button class="binbutton-small" id="b2" name="B2" value="done" onclick="do_done();">Done</button>

          </td>
         </tr>

        </table>
       </div>
    <br>

     <div class="col-75" style="word-wrap: normal;font-weight: bold; font-size: large; text-align: cput;">Scan the Bin to put this item into
    </div>
      </div>

     </div>
     </div>
    </div>
  </div>
 </form>

<style>
.collapsible {
  background-color: #87CEEB!important;
  color: white;
  cursor: pointer;
  padding: 10px;
  width: 100%;
  border: none;
  text-align: left;
  outline: none;
  font-size: 25px;
  font-weight: bold;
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
<script>
 document.form1.bin.focus();
function do_done()
{
 document.form1.func.value="donePressed";
 document.form1.submit();
}
</script>
<script>
function do_submit()
{
 document.form1.submit();
}
</script>
  
 </body>
</html>
