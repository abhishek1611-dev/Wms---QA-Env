select
p_l,part_number,
whs_qty,whs_code, whs_uom, whs_alloc,
whs_location
from PARTS,WHSELOC
where p_l like "%"
and whs_shadow = shadow_number
and whs_company = 1
and (whs_qty <> 0 or whs_alloc <> 0)
and whs_location like ' '
-- order by whs_location desc,p_l,part_number
order by 
p_l,part_number,
whs_location 
-- limit 50

;

-- order by whs_location, p_l,part_number
-- order by p_l,part_number, whs_location 
-- input limit #
-- input vendor
-- input P/L, class, subline, ...
-- input Zone, Aisle
