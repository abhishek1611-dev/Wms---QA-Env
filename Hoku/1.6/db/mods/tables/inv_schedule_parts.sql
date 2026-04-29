
ALTER TABLE inv_schedule_parts
ADD COLUMN added_source TINYINT(1) DEFAULT 0,
ADD COLUMN recount_flag TINYINT(1) DEFAULT 0,
ADD COLUMN is_deleted INT DEFAULT 0;
 