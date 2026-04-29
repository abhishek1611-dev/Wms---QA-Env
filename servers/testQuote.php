<?php

require_once("../include/db_main.php");
require_once("srv_hdr.php");

$db=new WMS_DB;

$update_table="COPTDESC";
$uFlds=setFldDef($db,$update_table);
$upd_flds=setFlds($db,$uFlds);
echo "<pre>";
print_r($uFlds);
print_r($upd_flds);

