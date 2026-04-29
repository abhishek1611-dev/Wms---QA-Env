select A.tote_id,tote_type,tote_shadow,p_l,part_number,tote_qty
from TOTEHDR A, TOTEDTL B, PARTS
where tote_company = 1
and B.tote_id = A.tote_id
and tote_type in (
"RET",
"PUT",
"MOV",
"RCV",
"RCS"
)
and shadow_number = tote_shadow
;

select paud_type,p_l,part_number,paud_floc,paud_qty
from PARTHIST, PARTS
where paud_company = 1
and paud_date > "2025-07-01"
and shadow_number = paud_shadow
and paud_type in (
"PUT",
"MOV"
)
;
