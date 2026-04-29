<?php
// Company.php -- set company number and invoke menu

session_start();
if (isset($_REQUEST["msg"])) $msg=$_REQUEST["msg"]; else $msg="";
if (isset($_REQUEST["ret_link"])) $ret_link=$_REQUEST["ret_link"]; else $ret_link="";
foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

//$setConfig=true;
require("{$wmsDir}/config.php");
//unset($setConfig);
 $menuprog="Company.php";

$comp=$wmsDefComp;
//echo "<pre>";
//print_r(get_defined_vars());
//exit;
$logo=$wmsSysLogo;

$sysDir=$wmsDir;

$sysName=$wmsSystem;
$sysLogo=$wmsLogo;
chdir($sysDir);
require_once("{$sysDir}/include/db_main.php");
//require_once("{$sysDir}/include/company_dropdown.php");
require_once("{$sysDir}/include/get_companys.php");
$db=new WMS_DB;
//$comp_select=company_dropdown($db,$comp,"All");
$comps=get_companys($db,0);
$comp_select=compSelect($comps);

if (isset($C1) and $C1 > 0 and isset($comps[$C1])) 
{
 $menuprog="index.php";
 $_SESSION["wms"]["company_num"]=$C1;
 $_SESSION["wms"]["wmsDefComp"] =$C1;
 $_SESSION["wms"]["wmsCompany"] =$comps[$C1]["company_name"];
 //$w=$comps[$C1];
 //unset($comps);
 //$comps=$w;
 //unset($w);
    $htm=<<<HTML
 <html>
 <head>
 <script>
window.location.href="{$menuprog}";
 </script>
 </head>
 <body>
 </body>
 </html>

HTML;
 echo $htm;
 exit;

}
if (count($comps) == 1)
{
   $htm=<<<HTML
 <html>
 <head>
 <script>
window.location.href="{$menuprog}";
 </script>
 </head>
 <body>
 </body>
 </html>

HTML;
 echo $htm;
 exit;

}
if ($msg <> "") $m=<<<HTML
<br><span style="color:red;text-align: center;">{$msg}</span>

HTML;
else $m="";

//if (strpos($ret_link,"newlogin.php") !== false) $ret_link="";

$htm=<<<HTML
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="/wms/Themes/Multipads/Style.css?=time()" type="text/css" rel="stylesheet">
<link rel="stylesheet" href="/wms/assets/css/wms.css">
<style>
body {font-family: Arial, Helvetica, sans-serif;}

/* Full-width input fields */
input[type=text], input[type=password] {
    width: 100%;
    padding: 12px 20px;
    margin: 8px 0;
    display: inline-block;
    border: 1px solid #ccc;
    box-sizing: border-box;
}

/* Set a style for all buttons */
button {
    background-color: #809fff;
    color: white;
    padding: 14px 20px;
    margin: 8px 0;
    border: none;
    cursor: pointer;
    width: 100%;
}

button:hover {
    opacity: 0.8;
}


/* Center the image and position the close button */
.imgcontainer {
    text-align: center;
    margin: 24px 0 12px 0;
    position: relative;
}

.container {
    padding: 16px;
}

span.psw {
    float: right;
    padding-top: 16px;
    display: none;  /* hidden until I'm ready for it */
}

/* The Modal (background) */
.modal {
    display: block;
    position: fixed; /* Stay in place */
    z-index: 1; /* Sit on top */
    left: 0;
    top: 0;
    width: 100%; /* Full width */
    height: 100%; /* Full height */
    overflow: auto; /* Enable scroll if needed */
    background-color: rgb(0,0,0); /* Fallback color */
    background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
    padding-top: 20px;
}

/* Modal Content/Box */
.modal-content {
    background-color: #fefefe;
    margin: 5% auto 15% auto; /* 5% from the top, 15% from the bottom and centered */
    border: 1px solid #888;
    width: 80%; /* Could be more or less, depending on screen size */
}

/* The Close Button (x) */
.close {
    position: absolute;
    right: 25px;
    top: 0;
    color: #000;
    font-size: 35px;
    font-weight: bold;
}

.close:hover,
.close:focus {
    color: red;
    cursor: pointer;
}

/* Add Zoom Animation */
.animate {
    -webkit-animation: animatezoom 0.6s;
    animation: animatezoom 0.6s
}

@-webkit-keyframes animatezoom {
    from {-webkit-transform: scale(0)}
    to {-webkit-transform: scale(1)}
}

@keyframes animatezoom {
    from {transform: scale(0)}
    to {transform: scale(1)}
}

}
</style>
</head>
<body>


<div id="id01" class="modal">
  <form class="modal-content animate" name="Login" action="{$menuprog}" method="get">
   <input type="hidden" name="ret_link" id="ret_link" value="{$ret_link}">
   <input type="hidden" name="msg" id="msg" value="">
    <div class="imgcontainer">
      <img src="{$sysLogo}" alt="Avatar" class="avatar">
  {$m}
<h2 valign="top">
      <img id="Image1" src="{$logo}" alt="{$sysName}" name="Image1">
 Select Company
</h2>
    </div>

    <div class="container">
      {$comp_select}

      <button type="submit">Select</button>
    </div>

  </form>
</div>

</body>
</html>
HTML;
echo $htm;

function compSelect($comps)
{
 global $menuprog;
 $htm=<<<HTML
<form name="form1" action="{$menuprog}" method="get">
    <input type="hidden" name="func" id="func" value="chooseType">
  <input type="hidden" name="nh" value="0">
  <input type="hidden" name="ctrlNum" value="0">
  <input type="hidden" name="scanBin" value="">
  <div class="w3-row-padding w3-margin-bottom">
    <div style="padding-top: 9px">
      <div class="container w3-light-blue w3-padding-8">
        <div class="w3-white">
          <div class="w3-padding-8 FormHeaderFont"></div>
          <span class="w3-light-blue"><br /></span>
          <div class="clear"></div>
          <div class="row">
            <div class="row">
              <table width="100%"
                class="table table-bordered table-striped"
              >
                <tr>
                  <td class="w3-white">
                      <div >
                        <table class="table table-bordered table-striped">
                          <tr>
                           <td colspan="4" align="center" class="FormHeaderFont">Select Company</td>
                          </tr>
                          <tr>
                            <td width="2%" class="FieldCaptionTD">Select</td>
                            <td width="5%" class="FieldCaptionTD">Company#</td>
                            <td width="25%" class="FieldCaptionTD w3-padding-8">Name</td>
                            <td width="5%" class="FieldCaptionTD">City</td>
                          </tr>

HTML;
$style='style="height: 35px;width: 35px;vertical-align: middle;"';
$cls="FormSubHeaderFont w3-white";
foreach($comps as $key=>$comp)
{
 $htm.=<<<HTML
 
              <tr>
                <td><input type="radio" {$style} value="{$key}" name="C1"/></td>
                <td class="{$cls}">{$comp["company_number"]}</td>
                <td nowrap class="{$cls}">{$comp["company_name"]}</td>
                <td nowrap class="{$cls}">&nbsp;&nbsp;{$comp["company_city"]}</td>
              </tr>
HTML;
} // end foreach comps

$htm.=<<<HTML
            </table>
          </div>
                    </div>
                  </td>
                </tr>
                <tr>
                  <td colspan="1" class="w3-white">&nbsp;</td>
                </tr>
              </table>
            </div>
          </div>
          <br />
        </div>
      </div>
    </div>
  </div>
</form>

HTML;
return $htm;
} // end compSelect

//if (!function_exists('array_key_first')) {
    function array_key_first(array $arr) {
if (is_array($arr) and count($arr) > 0) foreach ($arr as $key => $unused) {
      return $key;
    }
   return null;
  }
//}

?>
