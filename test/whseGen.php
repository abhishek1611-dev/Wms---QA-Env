<?php

$thisprogram=basename($_SERVER["PHP_SELF"]);

foreach (array_keys($_REQUEST) as $w) { $$w=$_REQUEST[$w]; }
//error_reporting(0);

if (!isset($zone)) $zone="";
if (!isset($aisles)) $aisles="";
if (!isset($bays)) $bays="";
if (!isset($shelfs)) $shelfs="";

$hdr=<<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta http-equiv="Content-Language" content="en-us">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="robots" content="noindex">
<meta name="viewport" content="width=device-width, initial-scale=1.5">


<link href="/wms/Themes/Multipads/Style.css?=time()" type="text/css" rel="stylesheet">
<link rel="stylesheet" href="/wms/assets/css/wms.css">

<style>
      @media (max-width: 780px) {
        .hidden-mobile {
          display: none;
        }
      }
      @media (max-width: 319px) {
        .hidden-mobile1 {
          display: none;
        }
      }
</style>
<title>Whse Bin Generator</title>

</head>
<body>

HTML;

$form=<<<HTML
 <form name="form1" action="{$thisprogram}">
<input type="hidden" name="B1" value="">
<input type="hidden" name="zone" value="{$zone}">
<input type="hidden" name="aisles" value="{$aisles}">
<input type="hidden" name="bays" value="{$bays}">
<input type="hidden" name="shelfs" value="{$shelfs}">

    Zone: <input type="text" style="text-transform:uppercase" name="zone" value="{$zone}">
    #Aisles: <input type="text" style="text-transform:uppercase" name="aisles" value="{$aisles}">
    #Bays: <input type="text" style="text-transform:uppercase" name="bays" value="{$bays}">
    #Shelves: <input type="text" style="text-transform:uppercase" name="shelfs" value="{$shelfs}">

<button class="binbutton-tiny" onclick="document.form1.submit();" name="B1" value="Generate">Generate</button>
<a href="{$thisprogram}"><input class="binbutton-tiny" type="button" name="R1" value="Reset"></a>
</form>

HTML;

$dhtm="";
     $w1=sprintf("%02d",$zone);
if (isset($B1) and $B1 == "Generate") 
{
 $dhtm.=<<<HTML
<table border="1">

HTML;
 $dhtm.=<<<HTML
<pre>\n\n
HTML;
  for ($a=1;$a<=$aisles;$a++)
  {
   for ($b=1;$b<=$bays;$b++)
   {
    for ($s=1;$s<=$shelfs;$s++)
    {
     $w2=sprintf("%02d",$a);
     $w3=sprintf("%02d",$b);
     $w4=sprintf("%02d",$s);
/*     $dhtm.=<<<HTML
      <tr>
       <td>{$w1}</td>
       <td>{$w2}</td>
       <td>{$w3}</td>
       <td>{$w4}</td>
       <td>\n</td>
      </tr>
HTML; */
     $dhtm.="{$w1}\t{$w2}\t{$w3}\t{$w4}\n";
    } // end of shelf loop
   } // end of bays loop
  } // end of aisle loop

/*  $dhtm.=<<<HTML
</table>

HTML; */

}
$htm=<<<HTML
{$hdr}
{$form}
{$dhtm}
</body>
</html>

HTML;
echo $htm;

?>
