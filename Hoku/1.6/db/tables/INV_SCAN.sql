ALTER TABLE `INV_SCAN`
  ADD COLUMN `actual_count` int DEFAULT NULL,
  ADD COLUMN `cnt_source` tinyint DEFAULT 0,
  ADD COLUMN `first_count` int DEFAULT -1,
  ADD COLUMN `inv_scad_id` int DEFAULT NULL,
  ADD COLUMN `old_qty` int DEFAULT 0,
  ADD COLUMN `host_qty` int DEFAULT 0,
  ADD COLUMN `recount_flag` int DEFAULT 0,
  ADD COLUMN `assign_to` int DEFAULT 0,
  ADD COLUMN `is_approved` int NOT NULL DEFAULT 0,
  ADD COLUMN `count_status` int NOT NULL DEFAULT 0,
  ADD COLUMN `date_counted` datetime DEFAULT NULL,
  ADD COLUMN `mark_as_counted` int DEFAULT 0,
ADD COLUMN `new_recount_qty` int DEFAULT 0,
ADD COLUMN `is_recount_first_time` int DEFAULT 0,
  MODIFY COLUMN `line_status` smallint NOT NULL DEFAULT 0;



ALTER TABLE `INV_SCAN` ADD COLUMN `new_recount_qty` int DEFAULT 0

-- Nov 13
ALTER TABLE `INV_SCAN`
ADD COLUMN `is_recount_first_time` int DEFAULT 0;
