
DROP INDEX IF EXISTS idx_whseqty_primarybin ON WHSEQTY;
CREATE INDEX idx_whseqty_primarybin ON WHSEQTY (primary_bin);

DROP INDEX IF EXISTS idx_whseqty_qtyavail ON WHSEQTY;
CREATE INDEX idx_whseqty_qtyavail ON WHSEQTY (qty_avail);