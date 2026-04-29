select pack_id as Tote,
host_po_num as PONum,
po_line_num  as POLine ,
batch_num  as Batch   ,
p_l as PL,
part_number as PartNumber,
part_desc as PartDesc,
primary_bin as MainBin,
shadow,
partUOM      ,
line_type as MT   ,
scanQty as Scanned,
totalOrd as ExtQty    ,
totalQty as QtyOrd     ,
qty_stockd as Stocked
from RCPT_SCAN, PARTS,WHSEQTY, POHEADER
where scan_status < 2
and recv_to <> "b"
and shadow in (select tote_shadow
 from TOTEHDR TH, TOTEDTL TD
where tote_code = RCPT_SCAN.pack_id
and TD.tote_id = TH.tote_id
and tote_shadow = RCPT_SCAN.shadow )
and shadow_number = shadow
and ms_shadow = shadow
and ms_company = 1
and wms_po_num = po_number
and p_l like "%"

order by pack_id,po_number,po_line_num,batch_num
;

