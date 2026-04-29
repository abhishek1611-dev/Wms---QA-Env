<?php
// standard_top.php -- standard top of program
// mm/dd/yy who initial  (mm/dd/yy is the date, who is you, inital is what you did)

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
error_reporting(0);

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir) . "/";

?>
