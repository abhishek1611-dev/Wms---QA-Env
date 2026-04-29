<?php

session_start();
require_once("include/db_main.php");
require_once("include/cl_Analytics.php"); 

$db=new WMS_DB;

$analytics = new UserAnalytics($db , $_SESSION["wms"]["company_num"] , $_SESSION["wms"]["UserID"]); 

$analytics->closeOpenTasks();

session_unset();

session_destroy();

header("Location: Login.php");
exit();