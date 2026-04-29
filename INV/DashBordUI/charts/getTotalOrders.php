<?php
//Test program and function to count total orders and to be picked and packed
//charts/getTotalOrders.php


$comp  = isset($_GET['company_num']) ? (int)$_GET['company_num'] : 0;
$fDate = isset($_GET['startDate']) ? date('Y-m-d', strtotime($_GET['startDate'])) : date('Y-m-d');
$tDate = isset($_GET['endDate'])   ? date('Y-m-d', strtotime($_GET['endDate']))   : date('Y-m-d');


// echo "<pre>";
// $Result=getOrderTotals($comp,$fDate,$tDate);
// print_r($Result);

function getOrderTotals($comp,$fDate,$tDate)
{
 // Get WMS directory configuration
 if (get_cfg_var('wmsdir')) {
    $wmsDir = get_cfg_var('wmsdir');
 } else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
 }

 $top = str_replace("/var/www", "", $wmsDir) . "/";

 require_once("{$wmsDir}/include/restSrv.php");
 $wmsIp="{$_SERVER["SERVER_ADDR"]}{$top}";
 $wmsServer="servers";

 $Server="http://{$wmsIp}{$wmsServer}/PICK_srv.php";

 $UserId="0";


 $stat="-2|3";
 $f=array("action"=>"fetchall",
  "numRows"=>9999,
  "startRec"=>1,
  "company"=>$comp,
  "custname"=>"",
  "statRange"=>$stat,
  "userId"=>$UserId
  );

 $rc=restSrv($Server,$f);
 $data=(json_decode($rc,true)); // dumps array
 if (isset($data["rowData"])) $rowData=$data["rowData"];
 else $rowData=array();

 //Step 1) Orders to be picked and order to be packed
 $addToTotal=0;
 $toBePicked=0;
 $toBePacked=0;

 if (count($data) > 0)
 {
  foreach ($rowData as $row=>$d)
  {
   if ($d["order_stat"] > 0  and $d["order_stat"] < 3)  $toBePicked++;
   if ($d["order_stat"] == -2 or $d["order_stat"] == 3) $toBePacked++;

   // See if out of date range
   $oDate=date("Y-m-d",strtotime($d["wms_date"])); // replace with your thru date
   if (($oDate >=$fDate) and $oDate <= $tDate)
   {
    $addToTotal++;
   }
  } // end foreach data
 } // end count data > 0

// Step 2) Getting order count
  $FrDate=date("Y/m/d",strtotime($fDate)); // replace with your thru date
  $ThDate=date("Y/m/d",strtotime($tDate)); // replace with your thru date
  $stat="4|9";
  $f=array("action"=>"fetchall",
  "numRows"=>9999,
  "startRec"=>1, 
  "company"=>$comp,
  "custname"=>"",
  "statRange"=>$stat,
  "fromDate"=>addslashes($FrDate),
  "thruDate"=>addslashes($ThDate),
  "userId"=>$UserId
  );

  $rc=restSrv($Server,$f);
  $data=(json_decode($rc,true)); // dumps array
  if (isset($data["rowData"])) $rowData=$data["rowData"];
  else $rowData=array();

  //Take total order count and add total # of orders retrieved in Step 1
  $totalOrders=count($rowData) + $addToTotal;

  $ret=array(
    "totalOrders"=>$totalOrders,
    "toBePicked"=>$toBePicked,
    "toBePacked"=>$toBePacked,
    );
 return $ret;
} // end getOrderTotals
