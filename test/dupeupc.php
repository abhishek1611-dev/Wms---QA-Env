<?php
require_once("../include/db_main.php");
$db=new WMS_DB;

$comp=1;
 $SQL=<<<SQL
select
upc,
p_l,part_number,
abs(alt_type_code) as Qty,
cnt,
qty_avail,
whs_location,
whs_qty
from DUPEALT,ALTERNAT,PARTS,WHSEQTY,WHSELOC
where alt_part_number = upc
and alt_type_code < 1
and shadow_number = alt_shadow_num
and ms_shadow = alt_shadow_num
and ms_company = 1
and whs_shadow = alt_shadow_num
and whs_company = 1
order by alt_part_number,p_l,part_number


SQL;

echo "<pre>";
$d=$db->gData($SQL);
print_r($d);

?>
