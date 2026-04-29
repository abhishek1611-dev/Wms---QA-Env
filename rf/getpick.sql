select
p_l,part_number,
qty_alloc,
sum(qtytopick - qty_picked) as onPick
from WHSEQTY,ITEMPULL,PARTS
where qty_alloc > 0
and shadow = ms_shadow
and shadow_number = ms_shadow
and (qtytopick - qty_picked) > 0
;
