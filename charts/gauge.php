<?php

if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);
if (get_cfg_var('wmsdir')) $wmsDir=get_cfg_var('wmsdir');
else { echo "<h1>WMS System is not Configured on this System</h1>"; exit; }
$top=str_replace("/var/www","",$wmsDir);


$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");

//$wmsInclude="{$wmsDir}/include"; // main include for this system
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");

$db=new WMS_DB;
$RcptSrv="http://{$wmsIp}{$wmsServer}/RcptLine.php";
require_once("getData.php");

$comp=1;

if (isset($_REQUEST["g"])) $g=$_REQUEST["g"]; else $g=0;

$gp=682; // how many parts to putaway from count of tote dtl for tote types (RCV,RCS,MOV,RET);
if ($g == 1)
{ 
 if (!isset($comp)) $comp=1;
 //$d=putawayDetail($db,$comp);
 //$d=putawayTotal($db,$comp);
 $d=getPOProcess($db,$comp);
    $rcv=$d["qtyRcv"];
    $left=$toStk=($d["qtyStk"] - $d["toStk"]);
    $toStk=$d["qtyStk"];
    $max=$rcv;
    $gp=$toStk + 1;
  //$max=$gp * 1.75; // how many parts were pending to putaway ( from open Batches, + (totedtl type  MOV, RCS and RET)
  $label="Putaway";
}
if ($g == 2)
{ 
  $rdate=date("m/d/Y");
  $w=totOrder1($db,$comp,$rdate,$range=0);
  $gp=0;
  $max=0;
  $totItems=0;
  $Orderd=0;
  $toPick=0;
  $Picked=0;
  $Shipped=0;
  if (count($w) > 0)
  {
   foreach ($w as $v)
   {
    if ($v["Stat"] > 0)
    { // stat 1 - 6
     $totItems=$totItems + $v["Items"];
     $Orderd=$Orderd + $v["qtyOrd"];
     $toPick=$toPick + $v["toPick"];
     $Picked=$Picked + $v["Picked"];
     $Shipped=$Shipped + $v["qtyShip"];
    }
   }
  }
  if ($toPick < 1) $toPick=-1;
  if ($Picked < 1) $Picked=0;
  $gp=$Picked;
  $max=$toPick;
  $label="Picking";
}
if ($g == 3)
{ 
  $gp=0;
  $max=-1;
  $label="Packing";
}
if ($g == 4)
{ 
  $gp=200;
  $max=$gp * 1.25; 
  $label="Counting";
}

//$max=$gp;
$gp=str_replace("$","",$gp);
$gp=str_replace(",","",$gp);
$profit=round($gp,0);
$t=round($max/3,0);
$rf=0;
$rt=$t;
$vals="    min:0, max: {$max},\n";
$vals.="   redFrom: 0, redTo: {$t},\n";
$yf=$t + 1;
$yt=$t * 2;
$vals.="   yellowFrom: {$yf}, yellowTo: {$yt},\n";
$gf=$yt + 1;
$gt=$max;
$vals.="   greenFrom: {$gf}, greenTo: {$gt},";

$wd=array(
"width"=>120,
"height"=>120,
"min"=>0,
"max"=>$max,
"redFrom"=>$rf,
"redTo"=>$rt,
"yellowFrom"=>$yf,
"yellowTo"=>$yt,
"greenFrom"=>$gf,
"greenTo"=>$gt
);
$vals="";
foreach($wd as $var=>$val)
{
 $vals.="{$var}: {$val},\n";
}
$vals.="minorTicks: 5\n";
          // width: 400, height: 120,
          // redFrom: 0, redTo: 15000,
          // yellowFrom:15001, yellowTo: 45000,
          // greenFrom:45001, greenTo: 60000,

//echo "<pre>{$vals}";
//print_r($wd);
//exit;

  //<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js">
$js_gauge=<<<HTML
<html>
  <head>
  <script type="text/javascript" src="https://www.google.com/jsapi"></script>
    <script type="text/javascript">
      google.load("visualization", "1", {packages:["gauge"]});
      google.setOnLoadCallback(drawChart);
      function drawChart() {

        var data = google.visualization.arrayToDataTable([
          ['Label', 'Value'],
          ["{$label}", {$profit}]
        ]);

        var options = { {$vals} };
        // var options = {
          // width: 120, height: 120,
          //minorTicks: 5
        //};

        var chart = new google.visualization.Gauge(document.getElementById('chart_div'));

        chart.draw(data, options);

  //      setInterval(function() {
          //data.setValue(0, 1, 40 + Math.round(60 * Math.random()));
          //chart.draw(data, options);
        //}, 13000);
        //setInterval(function() {
          //data.setValue(1, 1, 40 + Math.round(60 * Math.random()));
          //chart.draw(data, options);
        //}, 5000);
        //setInterval(function() {
          //data.setValue(2, 1, 60 + Math.round(20 * Math.random()));
          //chart.draw(data, options);
        //}, 26000);
      }
    </script>
  </head>
  <body>
    <div id="chart_div" style="width: 400px; height: 120px;"></div>
  </body>
</html>

HTML;

echo $js_gauge;
?>
