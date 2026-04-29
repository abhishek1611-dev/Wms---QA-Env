<?php
require_once("../include/db_main.php");
require_once("../include/cl_bins.php");
$db=new DB_MySQL;
$bin=new BIN;

$bin->Company=1;
$bin->User="1";

echo "<pre>";
$bin->lookUp("A-01-01-A",0);
print_r($bin);
?>

