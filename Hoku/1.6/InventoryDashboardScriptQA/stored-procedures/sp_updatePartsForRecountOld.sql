-- this code is working into local not QA
DROP PROCEDURE IF EXISTS sp_updatePartsForRecount;
DELIMITER $$
CREATE PROCEDURE `sp_updatePartsForRecount`(
    IN `p_scan_count_num` INT,
    IN `p_count_status` INT,
IN `p_selected_parts` TEXT, IN `p_parts_counts` TEXT
)
BEGIN
DECLARE v_pair TEXT;

DECLARE v_key TEXT;

DECLARE v_shadow TEXT;

DECLARE v_qty INT;

DECLARE v_comma_pos INT;

-- 1️Backup selected records into INV_SCAN_Recount
SET
    @insert_query = CONCAT(
        "INSERT INTO INV_SCAN_Recount (count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, ",
        "bin_avail, bin_alloc, qty_avail, qty_alloc, line_status, reason, actual_count, cnt_source, ",
        "first_count, inv_scad_id, old_qty, host_qty, recount_flag, assign_to) ",
        "SELECT count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, bin_avail, bin_alloc, ",
        "qty_avail, qty_alloc, line_status, reason, actual_count, cnt_source, first_count, inv_scad_id, qty AS old_qty, ",
        "host_qty, recount_flag, assign_to FROM INV_SCAN ",
        "WHERE CONCAT(TRIM(whse_loc),':',TRIM(shadow)) IN (",
        p_selected_parts,
        ") ",
        "AND count_num = ",
        p_scan_count_num
    );

    PREPARE stmt FROM @insert_query;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;

-- 2️ Set recount_flag = 1 in both tables
SET
    @update_flag_recount = CONCAT(
        "UPDATE INV_SCAN_Recount SET recount_flag = 1 ",
        "WHERE CONCAT(TRIM(whse_loc),':',TRIM(shadow)) IN (",
        p_selected_parts,
        ") ",
        "AND count_num = ",
        p_scan_count_num
    );

PREPARE stmt FROM @update_flag_recount;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET
    @update_flag_scan = CONCAT(
        "UPDATE INV_SCAN SET recount_flag = 1 ",
        "WHERE CONCAT(TRIM(whse_loc),':',TRIM(shadow)) IN (",
        p_selected_parts,
        ") ",
        "AND count_num = ",
        p_scan_count_num
    );

PREPARE stmt FROM @update_flag_scan;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

--  Reset qty = 0 for selected parts (prepare for new recount)
SET
    @reset_qty_recount = CONCAT(
        "UPDATE INV_SCAN_Recount SET qty = 0 ",
        "WHERE CONCAT(TRIM(whse_loc),':',TRIM(shadow)) IN (",
        p_selected_parts,
        ") ",
        "AND count_num = ",
        p_scan_count_num
    );

PREPARE stmt FROM @reset_qty_recount;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET
    @reset_qty_scan = CONCAT(
        "UPDATE INV_SCAN SET qty = 0 ",
"WHERE CONCAT(TRIM(whse_loc),':',TRIM(shadow)) IN (",
        p_selected_parts,
        ") ",
        "AND count_num = ",
        p_scan_count_num
    );

PREPARE stmt FROM @reset_qty_scan;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;

-- 4️Loop to update new qty values from p_parts_counts
-- Example input: 'Q B 26:5385:1,Q B 32:22425:2'
WHILE LENGTH(p_parts_counts) > 0 DO
SET
    v_comma_pos = LOCATE(',', p_parts_counts);

IF v_comma_pos > 0 THEN
SET
    v_pair = TRIM(
        SUBSTRING(
            p_parts_counts,
            1,
            v_comma_pos - 1
        )
    );

SET p_parts_counts = SUBSTRING( p_parts_counts, v_comma_pos + 1 );

ELSE SET v_pair = TRIM(p_parts_counts);

SET p_parts_counts = '';

END IF;

SET v_key = TRIM( SUBSTRING_INDEX(v_pair, ':', 1) );
-- whse_loc
SET
    v_shadow = TRIM(
        SUBSTRING_INDEX(
            SUBSTRING_INDEX(v_pair, ':', 2),
            ':',
            -1
        )
    );
-- shadow
SET v_qty = TRIM( SUBSTRING_INDEX(v_pair, ':', -1) );
-- qty

SET
    @update_qty_scan = CONCAT(
        "UPDATE INV_SCAN SET qty = ",
        v_qty,
        " WHERE count_num = ",
        p_scan_count_num,
        " AND TRIM(whse_loc) = '",
        v_key,
        "' AND TRIM(shadow) = '",
        v_shadow,
        "'"
    );

PREPARE stmt FROM @update_qty_scan;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET
    @update_qty_recount = CONCAT(
        "UPDATE INV_SCAN_Recount SET qty = ",
        v_qty,
        " WHERE count_num = ",
        p_scan_count_num,
        " AND TRIM(whse_loc) = '",
        v_key,
        "' AND TRIM(shadow) = '",
        v_shadow,
        "'"
    );

PREPARE stmt FROM @update_qty_recount;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;
--  New: Update inv_schedule_parts recount_flag = 1
SET
    @update_inv_schedule = CONCAT(
        "UPDATE inv_schedule_parts SET recount_flag = 1 ",
        "WHERE inv_batch_id = ",
        p_scan_count_num,
        " AND TRIM(wb_location) = '",
        v_key,
        "' AND TRIM(shadow_number) = '",
        v_shadow,
        "'"
    );

PREPARE stmt FROM @update_inv_schedule;

EXECUTE stmt;
DEALLOCATE PREPARE stmt;
END WHILE;

-- 5️Update statuses in INV_SCAD and INV_BATCH (as in your old code)
UPDATE INV_SCAD
SET count_status = p_count_status
    WHERE count_num = p_scan_count_num;

UPDATE INV_BATCH
SET count_status = p_count_status
    WHERE count_num = p_scan_count_num;
END $$
DELIMITER ;
