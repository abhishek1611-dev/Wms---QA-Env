<?php

$wmsDir="..";
$wmsInclude="../include";
$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/cl_rf1.php");
require_once("{$wmsInclude}/cl_template.php");
require_once("{$wmsInclude}/cl_PARTS2.php");
require_once("{$wmsInclude}/db_main.php");

//Display Header
$pg=new displayRF;
$pg->viewport="1.10";
$pg->dispLogo=false;
$title="";
$pg->title=$title;
$js="";
$msg="";
$msgcolor="blue";
$js.=<<<HTML
<!-- include the library -->
<script src="https://unpkg.com/html5-qrcode@2.0.9/dist/html5-qrcode.min.js"></script>
<style>
.myRed
{
color:#fff!important;
background-color:#ff7777!important
}
</style>
HTML;
$pg->jsh=$js;
if ($msg <> "") $pg->msg=$msg;
if ($msgcolor <> "")
{
 $pg->color=$msgcolor;
}
$pg->Display();

$htm=<<<HTML
<div id="qr-reader" style="width: 600px"></div>

<script>
function onScanSuccess(decodedText, decodedResult) {
    console.log('Code scanned = ' +  decodedText', decodedResult);
}
var html5QrcodeScanner = new Html5QrcodeScanner(
	"qr-reader", { fps: 10, qrbox: 250 });
html5QrcodeScanner.render(onScanSuccess);

<script>
HTML;

echo $htm;


