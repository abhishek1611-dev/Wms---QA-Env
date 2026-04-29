DROP TABLE IF EXISTS USER_TASKS;

CREATE TABLE USER_TASKS (
    task_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    company SMALLINT DEFAULT 1,
    user_id INT NOT NULL DEFAULT 0,
    task_type CHAR(3) DEFAULT '?',
    id_num INT NOT NULL,
    tote_id INT DEFAULT 0,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL
);

CREATE UNIQUE INDEX TASKS_idx1 
ON USER_TASKS (user_id, task_type, started_at, task_id);

CREATE UNIQUE INDEX TASKS_idx2 
ON USER_TASKS (tote_id, task_type, task_id);

CREATE UNIQUE INDEX TASKS_idx3 
ON USER_TASKS (id_num, task_id);