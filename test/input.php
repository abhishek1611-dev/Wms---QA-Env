<?php
print_r($_REQUEST);

if (isset($_REQUEST["scaninput"]))
{
 file_put_contents("/tmp/d.test1",$_REQUEST["scaninput"]);
}

$htm=<<<HTML
<!DOCTYPE html>
<html>
 <head>
 <title>Stock Check</title>
 <meta name="robots" content="noindex">
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.10, width=device-width, user-scalable=yes" />
 <script>
  window.name="stockchk";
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
</head>

 <body class="w3-light-grey" style="height:100%; width:100%" >
<!-- !PAGE CONTENT! -->
<div id="header" class="w3-container w3-light-blue" style="position:absolute; top:0px; left:0px; height:50px; right:0px;overflow:hidden;"> 
 <table width="98%" class="topnav1 z-blue">
  <tr>
   <td nowrap width="25%">
     <span><b><span id="pageTitle">Stock Check</span></b>
   </td>
     <div style='float:right;'>
      <div style='position: fixed; top:5px;'>
           <a class="menuI" title="Menu" href="/wms/webmenu.php"><img border="0" src="/wms/images/menu_grey.png"></a>

      </div>
     </div>

  </tr>
 </table>
</div>

 <div id="content" style="position:absolute; top:50px;left:0px; right:0px; overflow:auto;"> 
    
 <form name="form1" action="input.php" method="get">
  <input type="hidden" name="func" id="func" value="scanPart">
  <input type="hidden" name="lastfunc" value="">
  <div class="w3-row-padding w3-margin-bottom">
   <div class="w3-half">
    <div class="w3-container w3-blue">
     <span class="w3-w3-blue"><br></span>
     <div class="w3-clear"></div>
      <label class="wmslabel" for="scaninput" style="vertical-align: top;" >Scan</label>
      <input type="text" class="w3-white" onchange="do_bin();" value="" name="scaninput" placeholder="Scan Part, Bin or Tote" id="partnum" title="Scan or Enter Part, Bin or Tote">
     </div>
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

  
  
 </div> 
  
  
 </body>
</html>

HTML;

echo $htm;

