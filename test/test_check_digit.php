<?php

require_once("../include/cl_check_digit.php");

echo "<pre>";
$val="00629104150021";
$val="0699239000006";
$gln=new SSCC;
$cd=$gln->calc($val);
echo "<pre>Original value is {$val}, Check digited value is {$cd}\n";

// Or send GS1 account Prefix and container # to format complete number

$ap_gln="0699239";
$cont="1001";
$ww= $gln->bld_SSCC($ap_gln,$cont);

echo "full barcode string for GS1={$ap_gln} container={$cont} ={$ww}";

?>
