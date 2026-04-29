<?php

//*** TEST SCRIPT *********************************************************

$htm=<<<HTML
<!DOCTYPE html>
<html>
 <head>
 <title>Packing</title>
 <meta name="robots" content="noindex">
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.0, width=device-width, user-scalable=yes" />

 <link rel="stylesheet" href="/wms/assets/css/wdi3.css">
 <link rel="stylesheet" href="/wms/assets/css/font-awesome.min.css">
 <link rel="stylesheet" href="/wms/Themes/Multipads/Style.css">
 <link href="/jq/bootstrap.min.css" rel="stylesheet">
 <link rel="stylesheet" href="/wms/assets/css/wms.css">
 <script src="/jq/shortcut.js" type="text/javascript"></script>
</head>

HTML;
echo $htm;

$funcs=array(
  0=>array("fkey"=>"F1",
          "prompt"=>"Pack It",
          "name"=>"B1",
          "onClick"=>"do_pack('packit');",
          "value"=>"packit"
  ),
  1=>array("fkey"=>"F2",
          "prompt"=>"Scan Verify",
          "name"=>"BV",
          "onClick"=>"scanVerify('All');",
          "value"=>"Verify"
  ),
  2=>array("fkey"=>"",
          "prompt"=>"Cancel",
          "name"=>"B2",
          "onClick"=>"",
          "value"=>"Cancel"
  ),
 );

$htm=footer($funcs,true);
echo $htm;
//** END TEST SCRIPT ***************************************************/

//function footer($funcs,$cls="FieldCaptionTD")
function footer($funcs,$bottom=true,$cls="binbutton-small")
{
 /* funcs is an array of fkeys to display
  0=>"F1 - Previous",
  2=>"F2 - Next",
  ...  
New -----
 array(
  0=>array("fkey"=>"F1",
          "prompt"=>"Cancel",
          "name"=>"B1",
          "onClick"=>"do_something();",
          "value"=>"Cancel"
  ),
...
 );
	 
*/

$j=count($funcs);
if ($j < 2) $hpos="left"; else $hpos="center";
if ($bottom)
{ // add div to fixed bottom of screen
 $styl=<<<HTML
<style>
.RFfooter {
  position: fixed;
  left: 0;
  bottom: 0;
  height: 50px;
  width: 100%;
  color: white;
  text-align: {$hpos};
}
</style>

HTML;
} // end bottom is true , add div to fixed bottom of screen
else
{ // bottom is false, just add div after content
 $styl=<<<HTML
<style>
.RFfooter {
  width: 100%;
  color: white;
  text-align: {$hpos};
}
</style>

HTML;
}  // bottom is false, just add div after content
$fk="";
if ($j > 0)
{
 $i=0;
 $js="";
 foreach ($funcs as $pos=>$fkey)
  {
   $id="fKey{$i}";
   if (isset($fkey["fkey"]) and trim($fkey["fkey"]) <> "")
    { // fkey is set, add javascript
      $js.=<<<HTML
       shortcut.add("{$fkey["fkey"]}",function() {
        document.getElementById("{$id}").click();
});

HTML;
     $f=$fkey["fkey"] . "-";
    } // fkey is set, add javascript
    else $f="";
   if (isset($fkey["name"])) $nm=$fkey["name"]; else $nm=$id;
   if (isset($fkey["value"])) $v=$fkey["value"]; else $v="";
   if (isset($fkey["onClick"])) $oc=" onclick=\"{$fkey["onClick"]}\""; else $oc="";
   $fk.=<<<HTML
   <td><button class="{$cls}" id="{$id}" name="{$nm}" value="{$v}"{$oc}>{$f}{$fkey["prompt"]}</button></td>

HTML;
   $i++;
  }
} // end count > 0

$fjs="";
if ($js <> "") $fjs=<<<HTML

<script>
{$js}
</script>

HTML;

$footer=<<<HTML
{$styl}
<div class="RFfooter">
 <table width="100%">
  <tr>
{$fk}
  </tr>
</div>{$fjs}

HTML;
return($footer);

} // end footer
