<?php
//Header for data servers

require_once("../include/quoteit.php");
require_once("../include/db_main.php");
require_once("../include/wr_log.php");

$inputdata = file_get_contents("php://input");
$reqdata=json_decode($inputdata,true);
$db=new WMS_DB;

if (isset($u))
{
 require_once("../include/cl_addupdel.php");
 $upd=new AddUpdDel;
 unset($u);
}

$rdata = array();

