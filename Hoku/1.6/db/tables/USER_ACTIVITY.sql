DROP TABLE IF EXISTS USER_ACTIVITY;
CREATE TABLE USER_ACTIVITY (
  id int NOT NULL AUTO_INCREMENT PRIMARY KEY,
  company smallint NOT NULL,
  user_id int NOT NULL,
  activity_type char(3) NOT NULL,
  activity_date date NOT NULL,
  activity_hour tinyint NOT NULL,
  parts_scanned smallint DEFAULT '0',
  parts_not_scanned smallint DEFAULT '0',
  part_qty_scanned int DEFAULT '0',
  part_qty_not_scanned int DEFAULT '0',
  bins_scanned smallint DEFAULT '0',
  bins_not_scanned smallint DEFAULT '0',
  errors int DEFAULT '0',
  errors_resolved int DEFAULT '0',
  upcs_added smallint DEFAULT '0'
)
;

create index USER_ACTIVITY_hash on USER_ACTIVITY (company,user_id,activity_type,activity_date,activity_hour);