select whs_location,whs_shadow,UPPER(whs_location)
from WHSELOC
where whs_location <> ""
;
