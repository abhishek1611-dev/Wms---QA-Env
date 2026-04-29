DROP TABLE IF EXISTS `inv_schedule_parts`;

CREATE TABLE `inv_schedule_parts` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `part_number` CHAR(50) NOT NULL,
    `shadow_number` INT NOT NULL DEFAULT 0,
    `inv_batch_id` INT NOT NULL DEFAULT 0,
    `inv_scheduler_id` INT NOT NULL DEFAULT 0,
    `created_at` datetime DEFAULT NULL,
    `wb_location` varchar(255) DEFAULT NULL,
    `qty` INT DEFAULT 0,
    `added_source` TINYINT(1) DEFAULT 0,
    `recount_flag` TINYINT(1) DEFAULT 0,
    PRIMARY KEY (`id`)
);

ALTER TABLE inv_schedule_parts
ADD COLUMN added_source TINYINT(1) DEFAULT 0,
ADD COLUMN recount_flag TINYINT(1) DEFAULT 0,
ADD COLUMN is_deleted INT DEFAULT 0;
-- Dec 22
ALTER TABLE inv_schedule_parts ADD cost DECIMAL(10, 3);

ALTER TABLE inv_schedule_parts MODIFY cost DECIMAL(10, 3);