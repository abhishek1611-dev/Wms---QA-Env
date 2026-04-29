DROP TABLE IF EXISTS `USER_TASKS`;

CREATE TABLE `USER_TASKS` (
    `task_id` BIGINT NOT NULL AUTO_INCREMENT,
    `company` SMALLINT NOT NULL DEFAULT 1,
    `user_id` INT NOT NULL DEFAULT 0,
    `task_type` CHAR(3) NOT NULL DEFAULT 'GEN',
    `id_num` INT NOT NULL,
    `tote_id` INT DEFAULT 0,
    `started_at` TIMESTAMP NULL,
    `completed_at` TIMESTAMP NULL,
    PRIMARY KEY (`task_id`)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- UNIQUE indexes (corrected)
CREATE UNIQUE INDEX `TASKS_idx1` 
ON `USER_TASKS` (`user_id`, `task_type`, `started_at`);

CREATE UNIQUE INDEX `TASKS_idx2` 
ON `USER_TASKS` (`tote_id`, `task_type`);

CREATE UNIQUE INDEX `TASKS_idx3` 
ON `USER_TASKS` (`id_num`);