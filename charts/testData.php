
<?php

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);


$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");

//$wmsInclude="{$wmsDir}/include"; // main include for this system
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");
require_once("getData.php");

$db=new WMS_DB;
$RcptSrv="http://{$wmsIp}{$wmsServer}/RcptLine.php";


$comp=1;
//test data
echo "<h1>Incoming -------------------------------------------------------------</h1>";
echo "<pre>";
$incoming=getPOProcess($db,$comp);
print_r($incoming);

echo "</pre>";
echo "<h1>OutGoing -------------------------------------------------------------</h1>";
echo "<pre>";
$outgoing=totOrders($db,$comp);
print_r($outgoing);

//echo "Putaway Detail -------------------------------------------------------\n";
//$d=putawayDetail($db,1);
//echo "Putaway Detail\n";
//print_r($d);

echo "</pre>";
echo "<h1>Putaway Total --------------------------------------------------------</h1>";
echo "<pre>";
$x=putawayTotal($db,1);
print_r($x);

echo "</pre>";
echo "<h1>Pie Chart Data -------------------------------------------------------</h1>";
echo "<pre>";
$y=getAll($db,2,1,1);
print_r($y);

echo "</pre>";
echo "<h1>Recent Users ---------------------------------------------------------</h1>";
echo "<pre>";
$w=getRecentUsers($db);
print_r($w);


//$rdate=date("m/d/Y",strtotime("02/25/2025"));
//$w=totOrder1($db,$comp,$rdate,$range=1);
//print_r($w);
