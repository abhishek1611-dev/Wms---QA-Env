\! echo 'Receiving_in_Process';
select distinct 
packing_slip,
po_number,
host_po_num,
count(distinct A.batch_num) as Batches
from RCPT_SCAN A, RCPT_INWORK B, POHEADER C
where A.scan_status < 1
and C.wms_po_num = A.po_number
and B.batch_num = A.batch_num
and B.wms_po_num = A.po_number
group by host_po_num, packing_slip
;
-- open batches
\! echo 'Open_batches_for_po_1013';

select batch_num,count(*)
from RCPT_SCAN
where scan_status < 2
and po_number = 1013
;
-- get qty Ordered
\! echo 'Qty_Ordered';
select count(*) as Items, sum(qty_ord) as QtyOrd,
sum(qty_recvd) as prevRecd,
sum(qty_ord - qty_recvd) as Open
from POITEMS
where poi_po_num  = 1013

;
\! echo 'Current_Receivings';
select 
 count(*) as Items,
 sum(scanQty) as QtyScanned,
 sum(totalQty) as QtyRecvd,
sum(qty_stockd) as Stocked
from RCPT_SCAN
where po_number  = 1013
and scan_status < 2

;
\! echo 'Totes_used';
select distinct tote_code 
from RCPT_TOTE A, TOTEHDR B, RCPT_SCAN C
where po_number = 1013
and rcpt_num = batch_num
and B.tote_id = A.tote_id
;
\! echo 'Current Users';
select distinct A.batch_num,user_id,user_action,last_action 
from RCPT_USER A, RCPT_SCAN B
where po_number = 1013
and A.batch_num = B.batch_num
;
