<?php
// movePickLoc -- Move any picks that are open from a tote when putaway
//
// 08/16/25 dse initial

function movePickLoc($db,$comp,$tote_code)
{
 $ret=0;
 $SQL=<<<SQL
select ord_num,line_num,pull_num,shadow,whse_loc,qtytopick,qty_picked
from ITEMPULL
where qtytopick > qty_picked
and company = {$comp}
and whse_loc = "!{$tote_code}"

SQL;
 $totePicks=$db->gData($SQL);

 if (count($totePicks) > 0)
 {
  foreach ($totePicks as $key=>$pic)
  {
   $shadow=$pic["shadow"];
   $qtyopen=($pic["qtytopick"] - $pic["qty_picked"]);
   // see if there is enouth in the tote to fill
 $SQL=<<<SQL
select tote_qty
from TOTEHDR A , TOTEDTL B
where A.tote_code = "{$tote_code}"
and A.tote_company = {$comp}
and B.tote_id = A.tote_id
and tote_shadow = {$shadow}
and tote_qty < {$qtyopen}

SQL;
 $toteInv=$db->gData($SQL);
 if (count($toteInv) < 1)
 {  // the is not enough in the tote, search for another bin
  $SQL=<<<SQL
select whs_location, whs_qty
from WHSELOC
where whs_shadow = {$shadow}
and whs_company = {$comp}
and whs_qty >= {$qtyopen}

order by whs_code desc, whs_location

SQL;

  $otherBins=$db->gData($SQL);
  if (count($otherBins) > 0)
  { // found a bin
   if (isset($otherBins[1]))
   { // use the first record and change ITEMPULL and ITEMS whse_loc
    $newBin=$otherBins[1]["whs_location"];
    $SQL=<<<SQL
update ITEMPULL 
set whse_loc = "{$newBin}" 
where ord_num = {$pic["ord_num"]}
  and line_num = {$pic["line_num"]}
  and pull_num = {$pic["pull_num"]}

SQL;
    $rc=$db->Update($SQL);
    $SQL=<<<SQL
update ITEMS
set whse_loc = "{$newBin}" 
where ord_num = {$pic["ord_num"]}
  and line_num = {$pic["line_num"]}

SQL;
    $rc1=$db->Update($SQL);
    $ret=$rc + $rc1;
   } // use the first record and change ITEMPULL and ITEMS whse_loc
  } // found a bin
 }  // the is not enough in the tote, search for another bin

  } // end foreach totePicks
 } // end count totePicks > 0
 return $ret;
} // end movePickLoc
