DROP TABLE IF EXISTS `INV_SCAD`;

CREATE TABLE `INV_SCAD` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company` varchar(255) DEFAULT NULL,
  `count_num` int DEFAULT NULL,
  `create_by` varchar(255) DEFAULT NULL,
  `create_date` datetime DEFAULT NULL,
  `due_date` datetime DEFAULT NULL,
  `count_status` int DEFAULT 0,
  `count_type` int DEFAULT NULL,
  `max_count` int DEFAULT NULL,
  `by_bin_or_part` int DEFAULT NULL,
  `count_name` varchar(255) DEFAULT NULL, 
  `scanned_count` int DEFAULT 0,
  `remaining_count` int DEFAULT 0,
  `per_count` int DEFAULT 0,
  `reason` varchar(100) DEFAULT NULL,
  `label` varchar(1000) DEFAULT NULL,
  `is_cron_available` int DEFAULT 0,
  `inv_scheduler_id` int DEFAULT 0,
  PRIMARY KEY (`id`)
);
ALTER TABLE INV_SCAD ADD COLUMN is_deleted INT DEFAULT 0;
