<?php
require_once("../include/sort_files.php");
echo "<pre>";
$path="/usr1/wms/Outbound";
$files=scandir($path);
print_r($files);

$files=sortFiles($path,$files,false);

print_r($files);



