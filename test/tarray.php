<?php
$nh=0;
$hostordernum="123456";
$a=array();
  $a["func"]="orderOrTote";
  $a["nh"]=$nh;
  $a["scanTote"]="";
  $a["scaninput"]=$hostordernum;
  $h="";
  foreach ($a as $key=>$w)
   {
    $h.=<<<HTML
 <input type="hidden" name="{$key}" value="{$w}">

HTML;
   }
echo "<pre>";
print_r($a);

echo $h;
