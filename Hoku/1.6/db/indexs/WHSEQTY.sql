ALTER TABLE WHSEQTY
ADD INDEX idx_whseqty_primarybin (primary_bin),
ADD INDEX idx_whseqty_qtyavail (qty_avail);
