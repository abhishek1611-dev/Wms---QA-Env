DROP TABLE IF EXISTS `INV_SCAN_Recount`;

CREATE TABLE `INV_SCAN_Recount` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST,
  `count_num` int NOT NULL,
  `count_line` int NOT NULL,
  `userId` int NOT NULL DEFAULT 0,
  `whse_loc` varchar(18) NOT NULL DEFAULT ' ',
  `bin_type` char(1) NOT NULL,
  `shadow` int NOT NULL,
  `qty` int NOT NULL,
  `uom` char(3) NOT NULL,
  `bin_avail` int NOT NULL,
  `bin_alloc` int NOT NULL,
  `qty_avail` int NOT NULL,
  `qty_alloc` int NOT NULL,
  `line_status` smallint NOT NULL,
  `reason` varchar(40) DEFAULT ' ',
  `actual_count` int DEFAULT NULL,
  `cnt_source` tinyint DEFAULT 0,
  `first_count` int DEFAULT -1,
  `inv_scad_id` int DEFAULT NULL,
  `old_qty` int DEFAULT 0,
  `host_qty` int DEFAULT 0,
  `recount_flag` int DEFAULT 1,
  `is_approved` int NOT NULL DEFAULT 0,
  `assign_to` int DEFAULT NULL
);
