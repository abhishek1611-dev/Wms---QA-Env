<?php

echo "<pre>";
$agent=$_SERVER['HTTP_USER_AGENT'];
$ip=$_SERVER["REMOTE_ADDR"];

require_once("../include/Mobile_Detect.php");
$detect = new Mobile_Detect;
$device_type = ($detect->isMobile() ? ($detect->isTablet() ? 'tablet' : 'phone') : 'computer');


echo "type={$device_type}\n";
echo "agent={$agent}\n";
echo "ip={$ip}\n";

$md=var_export($detect,true);
file_put_contents("/tmp/mobile.log", $md);


