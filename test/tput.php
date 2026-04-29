
<?php

$wmsDir="..";
$wmsInclude="../include";
$thisprogram=basename($_SERVER["PHP_SELF"]);
require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");

echo "<pre>";
$db=new WMS_DB;

$frange="2025-12-11";
$trange="2025-12-11";

   $SQL=<<<SQL
select distinct paud_type,paud_tloc,paud_shadow, sum(paud_qty) as totalQty
from PARTHIST
where DATE(paud_date) between "{$frange}" and "{$trange}"
and paud_type in ("RCV","RCS","RET")
group by paud_type,paud_tloc,paud_shadow
SQL;


 $rdata=$db->gData($SQL);
 $totParts=0;
 $totQty=0;
 $totes="";
 if (count($rdata > 0))
 {
  foreach($rdata as $key=>$data)
  {
   $totParts++;
   $totQty=$totQty + $data["totalQty"];
   if ($totes == "") $comma=""; else $comma=",";
   $totes.=$comma . $data["paud_tloc"];
  }
 }

$SQL=<<<SQL
select count(*) as toPutaway, sum(tote_qty) as putQty
from TOTEHDR A,TOTEDTL B
where tote_type in ("RCV","RCS","RET","PUT")
and B.tote_id = A.tote_id

SQL;

  $toteParts=0;
  $toteQty=0;
  $rc=$db->query($SQL);
  $numrows=$db->num_rows();
  $i=1;
  while ($i <= $numrows)
  {
   $db->next_record();
     if ($numrows)
     {
        $toteParts=$db->f("toPutaway");
        $toteQty=$db->f("putQty");
     }
     $i++;
   } // while i < numrows

echo "    Total Qty Received = {$totQty}\n";
echo "  Total Qty to Putaway = {$toteQty}\n\n";
echo "  Total Parts Received = {$totParts}\n";
echo "Total Parts to Putaway = {$toteParts}\n";

exit;
