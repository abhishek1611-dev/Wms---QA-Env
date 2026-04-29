
CREATE TABLE overall_activity (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,

    company_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,

    activity_type VARCHAR(50) NOT NULL,
    activity_date DATE NOT NULL,
    activity_hour TINYINT NOT NULL,

    parts_scanned INT DEFAULT 0,
    parts_not_scanned INT DEFAULT 0,

    part_qty_scanned INT DEFAULT 0,
    part_qty_not_scanned INT DEFAULT 0,

    bins_scanned INT DEFAULT 0,
    bins_not_scanned INT DEFAULT 0,

    parts_per_hour DECIMAL(10,2) DEFAULT 0,
    pieces_per_hour DECIMAL(10,2) DEFAULT 0,
    scans_per_hour DECIMAL(10,2) DEFAULT 0,

    errors INT DEFAULT 0,
    errors_resolved INT DEFAULT 0,
    upcs_added INT DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

);





-- QA

CREATE TABLE overall_activity (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,

    company_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,

    activity_type VARCHAR(50) NOT NULL,
    activity_date DATE NOT NULL,
    activity_hour TINYINT NOT NULL,

    parts_scanned INT DEFAULT 0,
    parts_not_scanned INT DEFAULT 0,

    part_qty_scanned INT DEFAULT 0,
    part_qty_not_scanned INT DEFAULT 0,

    bins_scanned INT DEFAULT 0,
    bins_not_scanned INT DEFAULT 0,

    parts_per_hour DECIMAL(10,2) DEFAULT 0,
    pieces_per_hour DECIMAL(10,2) DEFAULT 0,
    scans_per_hour DECIMAL(10,2) DEFAULT 0,

    errors INT DEFAULT 0,
    errors_resolved INT DEFAULT 0,
    upcs_added INT DEFAULT 0,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
);
ALTER TABLE overall_activity
ADD COLUMN accuracy INT DEFAULT 0 AFTER scans_per_hour;

ALTER TABLE overall_activity
ADD COLUMN variance_qty INT DEFAULT 0,
ADD COLUMN variance_parts INT DEFAULT 0;



desc overall_activity;
