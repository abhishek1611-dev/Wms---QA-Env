<?php

echo "<pre>";
$str="0000";
for ($pos=1;$pos< 5;$pos++)
{
 $str=setLevel($str,$pos);
 echo "pos={$pos} str={$str}\n";
}

function setLevel($str,$pos)
{ // set bit position relative to 1 not 0 for a 4 char string
 $length=4;
 $pos=$pos -1;
 $left = substr($str, 0, $pos);
 $right = substr($str, $pos + 1);
 return substr("{$left}1{$right}",0,4);
} // end setLevel
