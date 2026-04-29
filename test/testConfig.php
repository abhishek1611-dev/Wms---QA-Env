<?php
require("../include/write_ini.php");

echo "<pre>";
//$ini_array = parse_ini_file("config.ini");
//print_r($ini_array);

// Parse with sections
$ini_array = parse_ini_file("config.ini", true);
print_r($ini_array);

write_ini_file("/tmp/config1.ini",$ini_array);
?>

