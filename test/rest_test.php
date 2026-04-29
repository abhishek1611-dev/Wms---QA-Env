<?php
// rest_test.php - Test REST service

session_start();
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);

require("../config.php");
require_once("../include/restSrv.php");

$hostcomp="A1";
$RESTSRV="http://{$wmsIp}{$wmsServer}/COMPANY_srv.php";
$r=array("action"=>"convert","host_company"=>$hostcomp);
echo $RESTSRV;
echo print_r($r);
   $rc=restSrv($RESTSRV,$r);
echo $rc;
   $ord1=(json_decode($rc,true));
echo "<pre>";
print_r($ord1);
exit;


$comp=1;
$ordernum=2;
$i=0;
//get open orders
$f[$i]=array("action"=>"fetchall",
"numRows"=>10,
"startRec"=>1,
"company"=>$comp,
"custname"=>"",
"order_num"=>$ordernum
);
$i++;
//get orders waiting for product 
$f[$i]=array("action"=>"fetchall",
"numRows"=>10,
"startRec"=>1,
"company"=>$comp,
"custname"=>"",
"order_num"=>$ordernum,
"statRange"=>"-1|-1"
);
$i++;

//get an order
$f[$i]=array("action"=>"fetchSingle",
"company"=>$comp,
"order_num"=>$ordernum
);
$i++;
//get an item
$f[$i]=array("action"=>"fetchLine",
"company"=>$comp,
"order_num"=>$ordernum,
"line_num"=>1
);
$i++;
//get info to pick an order
$f[$i]=array("action"=>"fetchPickOrder",
"company"=>$comp,
"order_num"=>$ordernum,
"line_num"=>1,
"zone"=>""
);
$i++;
//get open picks
$f[$i]=array("action"=>"fetchOpenPicks",
"company"=>$comp,
"zone"=>"A"
);
$i++;
//get an order zone info
$f[$i]=array("action"=>"orderZones",
"company"=>$comp,
"order_num"=>$ordernum
);

echo "<pre>";
foreach ($f as $flds)
{
$rc=restSrv("http://localhost/wms/servers/PICK_srv.php",$flds);
//echo $rc; // echo's json
// or 
echo "== Request =============================================\n";

print_r($flds);
echo "-- Response --------------------------------------------\n";
print_r(json_decode($rc,true)); // dumps array
echo "** End Response ****************************************\n\n";
} // end foreach f

