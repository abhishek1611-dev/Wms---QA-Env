select 
po_number,
po_line_num,
batch_num ,
shadow,
totalQty,
tote_qty,
scan_status
from TOTEDTL A,RCPT_SCAN B
where tote_id = 144
and tote_shadow = 89286
and B.shadow = tote_shadow
and pack_id = A.tote_id
and scan_status < 1
