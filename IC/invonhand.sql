select
p_l,part_number,qty_avail,qty_alloc,primary_bin
from PARTS,WHSEQTY
where  p_l = "DEN"
and ms_shadow = shadow_number
and ms_company = 1
and (qty_avail <> 0 or qty_alloc <> 0)
-- order by whs_location desc,p_l,part_number
order by 
p_l,part_number,
primary_bin 
-- limit 50

;

