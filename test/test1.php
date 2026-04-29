<?php

$wmsDir="..";
$wmsInclude="../include";
$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/cl_rf1.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/db_main.php");

echo "<pre>";
// Application Specific Variables -------------------------------------
$comp=1;
$scaninput="24006";
 $db=new WMS_DB;
 $pr=new PARTS;
 $pnum=trim(strtoupper($scaninput));
 $parts=$pr->chkPart($pnum,1);
print_r($pr);
?>
