<?php
// Display order dtl in dashbord
// 08/20/24 dse copied from rf to allow delete 
// 05/28/25 dse change orderNum check to "" instead of 0
// 01/23/26 dse initalize comp to company_num

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

if (!isset($nh)) $nh=0;

$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/chklogin.php");

require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/cl_rf1.php");
require_once("{$wmsInclude}/restSrv.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/setStatSO.php");
require_once("{$wmsInclude}/cl_ORDERS.php");
require_once("{$wmsInclude}/get_option.php");

$RESTSRV="http://{$wmsIp}{$wmsServer}/PICK_srv.php";

$db=new WMS_DB;
//echo "<pre>";
//print_r($_REQUEST);
//echo "</pre>";


if (isset($_REQUEST["orderNum"])) $orderNum=$_REQUEST["orderNum"]; else $orderNum="";
if (isset($_REQUEST["ordNum"])) $ordNum=$_REQUEST["ordNum"]; else $ordNum=0;
if (isset($_REQUEST["oStat"])) $oStat=$_REQUEST["oStat"]; else $oStat=9;
if (isset($_REQUEST["comp"])) $comp=$_REQUEST["comp"]; else $comp=$company_num;
if ($orderNum == "") exit;
if ($ordNum < 1) exit;
$opt=array();
$opt[29]=get_option($db,$comp,29);

if (isset($func) and $func == "deleteOrd")
{
 $o=new ORDERS;
 $o->load($ordNum);
 if (isset($o->Order))
 {
  $s=$o->Order["order_stat"];
  if ($s <> $oStat and $s > 1)
  { // order status has change and is now > 1
   // display message and close
   $si=setStatSO($s);
   $msg="Order {$orderNum} status has change to {$si}, Can't delete it now.";
   dispClose($msg);
  } // order status has change and is now > 1
  // Delete the Order
  $rc=$o->Delete($ordNum);
  if (substr($rc,-1) == "1") $msg= "Order {$orderNum} Deleted";
   else $msg = "An Error Occurred Trying to Delete Order={$orderNum}";
   dispClose($msg);

 } // order loaded
 else
 { // order no longer exist
  // display a message and close
  $msg="Order {$orderNum} no longer exists";
   dispClose($msg);
 } // order no longer exist
} // end func=deleteOrd
$req=array("action"=>"fetchOrder",
  "company"=>$comp,
  "scaninput"=>$orderNum,
  "process"=>"PACK"
   );
 $ret=restSrv($RESTSRV,$req);
 $w=(json_decode($ret,true));
 if (!isset($w["Order"])) exit;
 $oStat=$w["Order"]["order_stat"];

//echo " done";
//echo "<pre>";
//print_r($w);
//exit;


$pg=new displayRF;
$pg->viewport="1.0";
$pg->dispLogo=false;
$pg->Bootstrap=true;
$pg->noHeader=true;
if (isset($title)) $pg->title=$title;
if (isset($color)) $pg->color=$color; else $color="light-blue";

 $parser = new parser;
 $parser->theme("en");
 $parser->config->show=false;

$hiddens=<<<HTML
  <input type="hidden" name="func" id="func" value="">
  <input type="hidden" name="orderNum" id="orderNum" value="{$orderNum}">
  <input type="hidden" name="ordNum" id="ordNum" value="{$ordNum}">
  <input type="hidden" name="oStat" id="oStat" value="{$oStat}">

HTML;

unset($w["numRows"]);
$data=array(
"heading"=>"Order {$orderNum} Items",
"formName"=>"form1",
"formAction"=>$thisprogram,
"cols"=>5,
"color"=>"w3-blue",
"msg"=>"",
"items"=>$w["Items"],
"hiddens"=>$hiddens
);
    $buttons=array(
1=>array(
"btn_id"=>"b1",
"btn_name"=>"B1",
"btn_value"=>"Close",
"btn_onclick"=>"do_close();",
"btn_prompt"=>"Close"
)
);
if ( isset($spriv_thru) and $spriv_thru > $opt[29] and $oStat < 2)
{
 
  $buttons[2]=array(
"btn_id"=>"bd",
"btn_name"=>"Bd",
"btn_value"=>"Delete",
"btn_onclick"=>"do_delete();",
"btn_prompt"=>"Delete"
);
}
//echo "<pre>$spriv_thru";
//print_r($_SESSION);
//echo "</pre>";

if (isset($nobtn) and $nobtn > 0) $buttons=array();
$data["buttons"]=$buttons;
 
 $temPlate="dispOrdItems";
 $ret=$parser->parse($temPlate,$data);

$pg->title="Order # {$orderNum} Items";
$pg->Display();
$htm=<<<HTML
{$ret}
<script>
 function do_close()
 {
  //self.close();
  parent.cancel_modal()
 }
</script>
</body>
</html>

HTML;

echo $htm;
function dispClose($msg="")
{
 
     $htm=<<<HTML
<!DOCTYPE html>
<html>
<head>
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.0, width=device-width, user-scalable=yes" />

 <link rel="stylesheet" href="../Themes/Multipads/Style.css">
 <link rel="stylesheet" href="../assets/css/wms.css">
</head>
<body>
<!--Pick Complete -->
 <h3 class="FormHeaderFont" align="left">{$msg}</h3>
 <br>
 <button class="binbutton" style="background-color: #A9F5BC; color: black;" id="B1" name="B1" onclick="do_close();">Close</button>
<script>
function do_close()
{
  parent.cancel_modal()
}
</script>
</body>
</html>

HTML;
 echo $htm;
 exit;
} // end dispClose
?>
