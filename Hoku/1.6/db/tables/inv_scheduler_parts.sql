DROP TABLE IF EXISTS `inv_schedule_parts`;
CREATE TABLE `inv_schedule_parts` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `part_number` CHAR(50) NOT NULL,                
    `shadow_number` INT NOT NULL DEFAULT 0,         
    `inv_batch_id` INT NOT NULL DEFAULT 0,          
    `inv_scheduler_id` INT NOT NULL DEFAULT 0,      
   `created_at` datetime DEFAULT NULL,
     `wb_location` varchar(255) DEFAULT NULL,
    PRIMARY KEY (`id`)
);

ALTER TABLE inv_schedule_parts
ADD qty INT DEFAULT 0;


