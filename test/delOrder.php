<?php

require_once("../include/db_main.php");
$db=new WMS_DB;


echo "<pre>";

$o=10112;

$SQL[0]="delete from ITEMPULL where ord_num = {$o}";
$SQL[1]="delete from ITEMS where ord_num = {$o}";
$SQL[2]="delete from DROPSHIP where order_num = {$o}";
$SQL[3]="delete from ORDPACK where order_num = {$o}";
$SQL[4]="delete from ORDQUE where order_num = {$o}";
$SQL[5]="delete from ORDERS where order_num = {$o}";

foreach ($SQL as $key=> $S)
{
 $rc=$db->Update($S);
 echo "{$key} {$S} rc={$rc}\n";
}

?>
