select ms_shadow,qty_avail,sum(whs_qty)
from WHSEQTY,WHSELOC
where whs_shadow = ms_shadow
group by ms_shadow
having qty_avail <> sum(whs_qty)

;
