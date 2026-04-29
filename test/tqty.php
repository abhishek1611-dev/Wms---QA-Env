<?php

$data=array("totalQty"=> 6,"po_number"=>1013);

$rdata=array(1=>array( 
		"poi_line_num"=>1,
		"poi_status"=>0,
		"qty_ord"=>1,
		"qty_recvd"=>0),
             2=>array(
		"poi_line_num"=>1,
		"poi_status"=>0,
		"qty_ord"=>6,
		"qty_recvd"=>0)
);

echo "<pre>";
$qtyLeft=$data["totalQty"];
    foreach ($rdata as $rec=>$d)
    {
     $qo=$d["qty_ord"];
     $qr=$d["qty_recvd"];
     $left=($qo - $qr);
     $stat = 1;
     $toApply=$qtyLeft;
     if ($toApply > $left) $toApply=$left;
     if ($toApply < 1 and !isset($rdata[($rec + 1)])) $toApply=$qtyLeft;
     $qtyLeft=($qtyLeft - $toApply);
     if (($qr + $toApply) >= $qo) $stat=9;
   echo "ord={$qo} Recvd={$qr} toApply={$toApply} left={$qtyLeft} stat={$stat}\n";
    $SQL=<<<SQL
update POITEMS
set poi_status = {$stat},
    qty_recvd = qty_recvd + {$toApply}
    where poi_po_num = {$data["po_number"]}
     and poi_line_num = {$d["poi_line_num"]}

SQL;
echo "{$SQL}\n";
    }

