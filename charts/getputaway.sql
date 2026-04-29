select distinct tote_type,count(*) , sum(tote_qty) as qty
from TOTEDTL A
LEFT JOIN TOTEHDR B on B.tote_id = A.tote_id and tote_company = 1 and tote_code not like "JUNK%"
where tote_type <> ""
and tote_type <> "PIC"

group by tote_type
;

