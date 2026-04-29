DROP TABLE IF EXISTS `USER_ACTIVITY`;

CREATE TABLE `USER_ACTIVITY` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `company` SMALLINT NOT NULL,
  `user_id` INT NOT NULL,
  `activity_type` CHAR(3) NOT NULL,
  `activity_date` DATE NOT NULL,
  `activity_hour` TINYINT NOT NULL,
  `parts_scanned` SMALLINT DEFAULT 0,
  `parts_not_scanned` SMALLINT DEFAULT 0,
  `part_qty_scanned` INT DEFAULT 0,
  `part_qty_not_scanned` INT DEFAULT 0,
  `bins_scanned` SMALLINT DEFAULT 0,
  `bins_not_scanned` SMALLINT DEFAULT 0,
  `errors` INT DEFAULT 0,
  `errors_resolved` INT DEFAULT 0,
  `upcs_added` SMALLINT DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB 
DEFAULT CHARSET=utf8mb4 
COLLATE=utf8mb4_general_ci;

CREATE INDEX `idx_user_activity_hash`
ON `USER_ACTIVITY` (`company`, `user_id`, `activity_type`, `activity_date`, `activity_hour`);