<?php

// setPrimaryBin.php -- 
// 12/10/25 dse initial

function setPrimaryBin($db,$comp,$shadow,$bin)
{

 $ret=array();
 $ret["numRows"]=0;

 if (substr($bin,0,1) == "!")
 { // can't set tote as primary bin
  $ret["status"]="fail";
  $ret["message"]="Cannot set tote as primary bin";
  return $ret;
 } // can't set tgote to primary bin
 else
 { // ok to update primary bin

  // set all bins for this part to type O
  $SQL=<<<SQL
 update WHSELOC set whs_code = "O" 
 where whs_shadow = {$shadow}
   and whs_company = {$comp}
   and whs_code = "P"

SQL;
  $rc0=$db->Update($SQL);

 // update primary bin in qty record
  $SQL=<<<SQL
update WHSEQTY
set primary_bin = "{$bin}"
where ms_company = {$comp}
and ms_shadow = {$shadow}

SQL;
  $rc=$db->Update($SQL);

  // set the new promary bin
  $numRows=$db->NumRows;
  $SQL=<<<SQL
 update WHSELOC set whs_code = "P"
 where whs_shadow = {$shadow}
   and whs_company = {$comp}
   and whs_location = "{$bin}"

SQL;
  $rc0=$db->Update($SQL);

 // delete any empty bins for this part that are not the primary
   $SQL=<<<SQL
 delete from WHSELOC
where whs_company = {$comp}
  and whs_shadow = {$shadow}
  and whs_code <> "P"
  and whs_qty = 0
  and whs_alloc = 0

SQL;
  $rc0=$db->Update($SQL);


  $ret["numRows"]=$numRows;
  if ($numRows  > 0)
  {
   $ret["status"]="success";
   $ret["message"]="Primary Bin successfully Updated";
  }
  else 
  {
   $ret["status"]="fail";
   $ret["message"]="Primary Bin Not Updated, Please retry";
  }
 
  return $ret;
 } // ok to update primary bin
}
