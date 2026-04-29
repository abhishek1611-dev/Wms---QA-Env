<?php
function setStatSO($in)
{
 $w="";
 switch ($in)
  {
   case -1:
    $w="Awaiting Product";
    break;
   case 0:
    $w="Not Released";
    break;
   case 1:
    $w="Awaiting Pick";
    break;
   case -2:
    $w="Zero Picked";
    break;
   case 2:
    $w="Being Picked";
    break;
   case 3:
    $w="Being Packed";
    break;
   case 4:
    $w="In Shipping";
    break;
   case 5:
    $w="Whse Done";
    break;
   case 6:
    $w="Sent to Host";
    break;
   case 7:
    $w="Complete";
    break;
   case 9:
    $w="Done/Delete";
    break;
  } // end switch in
 return $w;
} // end setStat
?>
