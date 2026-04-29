ALTER TABLE `INV_USERS`
  ADD COLUMN `first_access` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN `qty_count` int DEFAULT 0,
  ADD COLUMN `user_status` tinyint DEFAULT 0,
  ADD COLUMN `last_part` char(50) DEFAULT NULL,
  ADD COLUMN `last_part_pl` varchar(50) DEFAULT NULL,
  ADD COLUMN `last_bin` char(50) DEFAULT NULL,
 

