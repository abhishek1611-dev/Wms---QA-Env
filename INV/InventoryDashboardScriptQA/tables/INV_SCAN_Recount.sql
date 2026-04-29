DROP TABLE IF EXISTS `INV_SCAN_Recount`;

CREATE TABLE `INV_SCAN_Recount` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `count_num` INT NOT NULL,
  `count_line` INT NOT NULL,
  `userId` INT NOT NULL DEFAULT 0,
  `whse_loc` VARCHAR(18) NOT NULL DEFAULT ' ',
  `bin_type` CHAR(1) NOT NULL,
  `shadow` INT NOT NULL,
  `qty` INT NOT NULL,
  `uom` CHAR(3) NOT NULL,
  `bin_avail` INT NOT NULL,
  `bin_alloc` INT NOT NULL,
  `qty_avail` INT NOT NULL,
  `qty_alloc` INT NOT NULL,
  `line_status` SMALLINT NOT NULL,
  `reason` VARCHAR(40) DEFAULT ' ',
  `actual_count` INT DEFAULT NULL, 
  `cnt_source` TINYINT DEFAULT 0,
  `first_count` INT DEFAULT -1,
  `inv_scad_id` INT DEFAULT NULL,
  `old_qty` INT DEFAULT 0,
  `host_qty` INT DEFAULT 0,
  `recount_flag` INT DEFAULT 1,
  `is_approved` INT NOT NULL DEFAULT 0,
  `assign_to` INT DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;