<?php
$wmsInclude="../../include";
require_once("{$wmsInclude}/db_main.php");
$db=new WMS_DB;

$SQL=<<<SQL
select * from tmpPartChg

SQL;

$parts=$db->gData($SQL);

$output=<<<HTML
<!DOCTYPE html>
<html>
 <head>
 <title>Test pnum chg Inv</title>
 <meta name="robots" content="noindex">
 <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
 <meta name="viewport" content="initial-scale=1.10, width=device-width, user-scalable=yes" />
 <script>
  window.name="testinv";
 </script>

 <link rel="stylesheet" href="/wms/Themes/Multipads/Style.css">

</head>
<body>

<table>

HTML;
if (count($parts) > 0)
{
 foreach ($parts as $key=>$part)
 {
  $oSQL=<<<SQL
select qty_avail from WHSEQTY
where ms_shadow = {$part["oshadow"]}
SQL;
  $nSQL=<<<SQL
select qty_avail from WHSEQTY
where ms_shadow = {$part["nshadow"]}
SQL;
//echo "<pre>";
//print_r($part);
//exit;
  
    $parts[$key]["oQty"]=gqty($db,$oSQL);
    if ($part["nshadow"] < 1) $parts[$key]["nQty"]="NOF";
     else $parts[$key]["nQty"]=gqty($db,$nSQL);
 $p=$parts[$key];
 $ind="-->";
 $oq=$p["oQty"];
 $nq=$p["nQty"];
 if ($nq == "NOF") $ind=" ==";

 $cls="";
 $ocls="";
 if ($ind == " ==") $cls="class=\"AltDataTD\"";
 if (intval($nq) > 0) $cls="class=\"Alt4DataTD\"";
 if (intval($oq) > 0) $ocls="class=\"Alt7DataTD\"";
 if (intval($nq) > 0 and intval($oq) > 0 ) $cls="class=\"Alt2DataTD\"";
 $output.=<<<HTML
<tr>
 <td>{$p["p_l"]}</td>
 <td>{$p["opart"]}</td>
 <td {$ocls}>{$p["oQty"]}</td>
 <td>{$ind}</td>
 <td>{$p["npart"]}</td>
 <td {$cls}>{$p["nQty"]}</td>
</tr>
HTML;

 } // end foreach parts
} // end parts count > 0
$output.=<<<HTML
</table>
</body>
</html>

HTML;
//echo "<pre>";
//print_r($parts);
echo $output;

function gqty($db,$SQL)
{
 $ret=0;
   $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $ret=$db->f("qty_avail");
     }
     $i++;
   } // while i < numrows
return $ret;

} // end gqty
?>
