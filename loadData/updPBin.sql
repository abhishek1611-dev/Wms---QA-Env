select 'update WHSEQTY set primary_bin ="',whs_location,'" where ms_company = 1 and ms_shadow =',whs_shadow
from WHSELOC
where whs_location <> ""
;
