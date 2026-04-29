<?php

$fname="/usr1/FPS/Parts_20230118_144900.txt";
$data=file($fname);

echo "<pre>";
//print_r($data);

$bins=array();
$bi=0;
$parts=array();
$pi=0;
$i=0;
$mlen=0;
if (count($data) > 0) foreach ($data as $rec=>$d)
{
 $d=str_replace("\n","",$d);
 $d=str_replace('"','',$d);
 if (strlen($d) > 10)
 { // good record
  $w=explode("\t",$d);
   if ($i == 0)
   { // field headings
    $fields=array();
    foreach ($w as $fnum=>$fld)
     { 
      $fields[$fnum]=str_replace(" ","_",$fld);
     }
    $i++;
    print_r($fields);
   } // field headings
   else
   { // it's data
    if (isset($w[6]))
    {
     $qty=$w[3];
     $bin=$w[6];
     if (isset($w[7])) $note=$w[7]; else $note="";
     $pn=$w[0] . " " . $w[1];

     if (strlen($bin) > $mlen) $mlen=strlen($bin);
     if (strlen($bin) > 18) echo "Oversized Bin: {$bin}\n";
     if (strpos($note,",")) echo "Part#: {$pn} multiBin: {$note}\n";
     if (intval($qty) > 0 and trim($bin) <> "") 
      { 
       if (!isset($bins[$bin]))
       {
         $bins[$bin]=$pn;
         $bi++;
       }
       else
       {
        if (strpos($bins[$bin],$pn) === false) $bins[$bin].="," . $w[0] . " " . $w[1];
       }
      }
    } // w[6] is set
   } // it's data
 } // good record
} // end foreach data
 echo "bins={$bi}   Max Length={$mlen}\n";
ksort($bins);
$fn="/tmp/FPS_loc.txt";
$output="Bin\tPart(s)\n";
foreach ($bins as $bin=>$p)
{
 $output.="{$bin}\t{$p}\n";
}
//echo $output;
//file_put_contents($fn,$output);
