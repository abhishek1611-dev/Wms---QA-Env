<?php
// standard call stored procedure query return rc from the procedure

//Load an array of the stored procedures
// if the param is INPUT & Output, add the IO element
$sparams=array(
 0=>array( "value"=>$po,            "type"=>"INT"),
 1=>array( "value"=>$shadow,        "type"=>"INT"),
 2=>array( "value"=>$comp,          "type"=>"INT"),
 3=>array( "value"=>$vendor,        "type"=>"STR"),
 4=>array( "value"=>$theUser,       "type"=>"INT"),
 5=>array( "value"=>$hpo,           "type"=>"STR"),
 6=>array( "value"=>"Direct To Bin","type"=>"STR"),
 7=>array( "value"=>"RCV",          "type"=>"STR"),
 8=>array( "value"=>$qty,           "type"=>"INT"),
 9=>array( "value"=>$partUOM,       "type"=>"STR"),
 10=>array("value"=>$theBin,        "type"=>"STR"),
 11=>array("value"=>1,              "type"=>"INT"),
 12=>array("value"=>$tmp["cost"],   "type"=>"STR"),
 13=>array("value"=>$tmp["core"],   "type"=>"STR"),
 14=>array("value"=>0,              "type"=>"INT","IO"=>true),
 15=>array("value"=>0,              "type"=>"INT"),
 16=>array("value"=>$binType,       "type"=>"STR")
);

//exec the stored procedure
$rc=$db->execStored("wp_updQty",$sparams);

