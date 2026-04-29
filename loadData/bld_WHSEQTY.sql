select shadow_number,1," ", 0,0,0,0,0,0,0,0,0,0,0,0,cost,core
from PARTS
where p_l <> "NOF"
-- and p_l like "3%"
and shadow_number not in (select ms_shadow from WHSEQTY where ms_shadow = PARTS.shadow_number and ms_company = 1)

;
