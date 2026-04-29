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
$RESTSRV="http://{$wmsIp}{$wmsServer}/whse_srv.php";
//$RESTSRV="http://{$wmsIp}{$wmsServer}/nWMS2ERP.php";
$r=array("action"=>"finalizeCount",
    "comp"=> "1",
    "countNum"=> "316",
    "countStat"=> "Finalize",
    "wmsServer"=> "\/wms\/servers",
    "calledFrom"=> "CreateBatchCount_srv.php",
    "userId"=> "21"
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



