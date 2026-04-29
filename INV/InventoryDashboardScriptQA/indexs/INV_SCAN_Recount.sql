DROP INDEX IF EXISTS idx_count_num ON INV_SCAN_Recount;
CREATE INDEX idx_count_num ON INV_SCAN_Recount (count_num);

DROP INDEX IF EXISTS idx_shadow ON INV_SCAN_Recount;
CREATE INDEX idx_shadow ON INV_SCAN_Recount (shadow);

DROP INDEX IF EXISTS idx_whse_loc ON INV_SCAN_Recount;
CREATE INDEX idx_whse_loc ON INV_SCAN_Recount (whse_loc);


