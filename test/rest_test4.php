<?php
// rest_test.php - Test REST service

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

require("../config.php");
require_once("../include/restSrv.php");

echo "<pre>";
$hostcomp="A1";
$wmsIp=$_SERVER["SERVER_ADDR"];
$wmsServer= "/wms/servers";
$RESTSRV="http://{$wmsIp}{$wmsServer}/PO_srv.php";
$r=array(
    "action"=> "putAway",
    "company"=> 1,
    "userId"=> "1",
    "wms_po_num"=> "",
    "host_po_num"=> "",
    "batch"=> "0",
    "toteId"=> "110",
    "shadow"=> "638",
    "primaryBin"=> "BAT26\/LOBBY",
    "qtyStockd"=> "1",
    "BinTote"=> "J J 32",
    "partUOM"=> "EA",
    "pkgQty"=> "1",
    "calledFrom"=> "putaway.php"
 );

echo $RESTSRV;
echo print_r($r);
$aa=json_encode($r);
   $rc=restSrv($RESTSRV,$r);
echo $rc;
echo $aa;
exit;
   $ord1=(json_decode($rc,true));
print_r($ord1);
if (isset($ord1["Data"])) print_r(json_decode($ord1["Data"],true)); // dumps array
exit;



