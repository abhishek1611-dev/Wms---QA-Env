select po_type,A.wms_po_num, A.batch_num,
po_status, batch_status
from RCPT_INWORK A, RCPT_BATCH C, POHEADER B
where C.batch_num = A.batch_num
and B.wms_po_num = A.wms_po_num
-- and po_type = "R"
and batch_status = 7
and po_status < 7
;
