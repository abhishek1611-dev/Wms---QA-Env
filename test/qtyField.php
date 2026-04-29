<?php

require_once("../include/qtyField.php");

$qf=new qtyField;
$js=$qf->js;
$h=$qf->qtyInput();

$htm=<<<HTML
<!DOCTYPE html>
<html>
 <head>
 <meta name="robots" content="noindex">
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.10, width=device-width, user-scalable=yes" />
  <link rel="stylesheet" href="/wms/assets/css/wdi3.css">
 <link rel="stylesheet" href="/wms/assets/css/font-awesome.min.css">
 <link rel="stylesheet" href="/wms/Themes/Multipads/Style.css">
 <link href="/jq/bootstrap.min.css" rel="stylesheet">
 <link rel="stylesheet" href="/wms/assets/css/wms.css">
{$js}
 </head>
 <body>
{$h}
</body>
</html>

HTML;


echo $htm;
