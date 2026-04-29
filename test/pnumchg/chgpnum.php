<?php
$wmsInclude="../../include";
require_once("{$wmsInclude}/db_main.php");
$db=new WMS_DB;

$SQL=<<<SQL
select * from tmpPartChg
where nshadow > 0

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
    $aoSQL=<<<SQL
select * from ALTERNAT
where alt_shadow_num = {$part["oshadow"]}
and alt_type_code < 9999
order by alt_type_code desc

SQL;
    $anSQL=<<<SQL
select * from ALTERNAT
where alt_shadow_num = {$part["nshadow"]}
and alt_type_code < 9999
order by alt_type_code desc

SQL;
    $oSQL=<<<SQL
select * from WHSEQTY
where ms_shadow = {$part["oshadow"]}
SQL;
  $nSQL=<<<SQL
select * from WHSEQTY
where ms_shadow = {$part["nshadow"]}
SQL;
    $parts[$key]["oq"]=0;
    $parts[$key]["nq"]=0;
    $parts[$key]["ol"]=0;
    $parts[$key]["nl"]=0;
    //$parts[$key]["oa"]=0;
    //$parts[$key]["na"]=0;
    $parts[$key]["oQty"]=gdata($db,$oSQL);
    $parts[$key]["nQty"]=gdata($db,$nSQL);
    if (isset($parts[$key]["oQty"][1]) and $parts[$key]["oQty"][1]["qty_avail"] > 0)  $parts[$key]["oq"]=$parts[$key]["oQty"][1]["qty_avail"];
    if (isset($parts[$key]["nQty"][1]) and $parts[$key]["nQty"][1]["qty_avail"] > 0)  $parts[$key]["nq"]=$parts[$key]["nQty"][1]["qty_avail"];
      $oSQL=<<<SQL
select * from WHSELOC
where whs_shadow = {$part["oshadow"]}
SQL;
  $nSQL=<<<SQL
select * from WHSELOC
where whs_shadow = {$part["nshadow"]}
SQL;

   $parts[$key]["oLoc"]=gdata($db,$oSQL);
   $parts[$key]["nLoc"]=gdata($db,$nSQL);
   $qoh=0;
   if (isset($parts[$key]["oLoc"]) and count($parts[$key]["oLoc"]) > 0) 
   {
    foreach ($parts[$key]["oLoc"] as $k=>$a)
    {
     $qoh=$qoh + $a["whs_qty"];
    }
   }
   $parts[$key]["ol"]=$qoh;
   $qoh=0;
   if (isset($parts[$key]["nLoc"]) and count($parts[$key]["nLoc"]) > 0)
   {
    foreach ($parts[$key]["nLoc"] as $k=>$a)
    {
     $qoh=$qoh + $a["whs_qty"];
    }
   }
   $parts[$key]["nl"]=$qoh;


   $parts[$key]["oAlt"]=gdata($db,$aoSQL);
   $parts[$key]["nAlt"]=gdata($db,$anSQL);
 $p=$parts[$key];

 } // end foreach parts
} // end parts count > 0
$output.=<<<HTML
</table>
</body>
</html>

HTML;
// Parts are loaded, make SQLs
 foreach ($parts as $key=>$part)
 {
  if (isset($SQL)) unset($SQL);
  $SQL=array();
  $oshadow=$part["oshadow"];
  $nshadow=$part["nshadow"];
  // if new qty is 0 use old part
  $ok=false;
  if ($part["nq"] == 0) $ok=true;
  if ($part["oq"] == 0 and $part["nq"] > 0) $ok=false;
  if ($ok)
  { // change part number to new number, change alternates, delete new part
  $SQL[0]=<<<SQL
update ALTERNAT set alt_type_code = 1 
where alt_shadow_num = {$oshadow}
and alt_type_code between 9997 and 9998

SQL;
  $SQL[1]=<<<SQL
update ALTERNAT set alt_shadow_num = {$oshadow}
where alt_shadow_num = {$nshadow}
and alt_type_code between 9997 and 9998

SQL;
$SQL[2]=<<<SQL
delete from WHSELOC where whs_shadow = {$nshadow}

SQL;
$SQL[3]=<<<SQL
delete from WHSEQTY where ms_shadow = {$nshadow}

SQL;
$SQL[4]=<<<SQL
delete from PARTS where shadow_number = {$nshadow}

SQL;
   
   $SQL[5]=<<<SQL
update PARTS set part_number = "{$part["npart"]}"
where shadow_number = {$oshadow}

SQL;
  $SQL[6]=<<<SQL
delete from tmpPartChg 
where opart = "{$part["opart"]}"
and npart = "{$part["npart"]}"

SQL;
 
echo "<pre>";
 foreach ($SQL as $j=>$sql)
 {
 $rc=0;
  $rc=$db->Update($sql);
  echo "{$j} ) $rc\n{$sql}\n";
 }
  } // change part number to new number, change alternates, delete new part

 } // end foreach parts

echo "<pre>";
print_r($parts);
exit;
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
function gdata($db,$SQL)
{

$ret=array();
$rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows and $db->Record)
     {
      foreach ($db->Record as $key=>$data)
       {
        if (!is_numeric($key)) { $ret[$i]["$key"]=$data; }
       }
     }
    $i++;
  } // while i < numrows
 return $ret;
} // end gdata
?>
