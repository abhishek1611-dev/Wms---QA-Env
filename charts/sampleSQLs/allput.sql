select tote_code as Tote,
tote_type as Type,
tote_ref as Ref,
primary_bin as MainBin,
p_l as PL,
part_number as PartNumber,
part_desc as PartDesc,
tote_shadow,
tote_qty as Qty,
unit_of_measure as partUOM
from TOTEHDR, TOTEDTL,PARTS,WHSEQTY
where tote_type in ("RCV","PUT","MOV","RCS","RET")
and tote_code not like "JUNK%"
and TOTEDTL.tote_id = TOTEHDR.tote_id
and shadow_number = tote_shadow
and ms_shadow = tote_shadow
and ms_company = 1
and p_l like "%"

order by tote_code,primary_bin, p_l, part_number
;

