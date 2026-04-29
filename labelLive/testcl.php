<?php
$wmsInclude="/var/www/wms/include";
require_once("{$wmsInclude}/db_main.php");
require_once("cl_llXmit.php");
//require_once("test_ll_class.php");

//Get internal order#
$ordNum=10157;
//ask # of copies
$copies=1; 
$comp=1;
$labelId=1;

$db = new WMS_DB;
$ll = new LabelLive;
$ll->init($db,$comp,$labelId,$copies);
//$ll->init($comp,$labelId,$copies);
$rc=$ll->getData("$ordNum","iship");
//echo "<pre>";
//print_r($ll);
//exit;
$rc1=$ll->llprint($rc,$copies);
echo "<pre>";

echo "Sending to {$ll->labelData["pc_ip"]} port: {$ll->labelData["pc_port"]} api: {$ll->api}\n";
echo "\nResult {$ll->status}\n";

print_r($rc);

exit;
$hdr="";
$out="";
foreach ($rc as $key =>$val)
{
 $hdr.="\"{$key}\",";
 $out.="\"{$val}\",";
}
header("Content-Type: application/vnd.ms-excel");
header("Content-disposition: inline; filename=\"label.csv\"");
header("Expires: 0");
echo "{$hdr}\n";
echo "{$out}\n";
exit;

$rc1=$ll->llprint($rc,$copies);

print "\nresult={$rc1}\n";

