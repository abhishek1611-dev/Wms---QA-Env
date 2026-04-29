
DROP TABLE IF EXISTS `inv_parts_scan`;
CREATE TABLE `inv_parts_scan` (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    count_num INT,
    p_l CHAR(10) NULL,
    part_number CHAR(100) NULL,
    shadow_number INT NULL,
    userid INT,
    last_bin CHAR(50) NULL,
    last_access TIMESTAMP,
    is_skipped TINYINT(1) NOT NULL DEFAULT 0
);
 