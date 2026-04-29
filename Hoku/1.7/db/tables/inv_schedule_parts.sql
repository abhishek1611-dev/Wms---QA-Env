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
   `is_deleted` int DEFAULT 0,
    PRIMARY KEY (`id`)
);
