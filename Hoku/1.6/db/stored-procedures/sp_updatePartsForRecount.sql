DROP PROCEDURE IF EXISTS sp_updatePartsForRecount;
DELIMITER $$

CREATE PROCEDURE sp_updatePartsForRecount(
    IN p_scan_count_num INT,
    IN p_count_status INT,
    IN p_selected_parts TEXT,
    IN p_parts_counts TEXT
)
BEGIN
DECLARE v_pair TEXT;
DECLARE v_key TEXT;
DECLARE v_shadow TEXT;
DECLARE v_qty INT;
DECLARE v_comma_pos INT;

-- 1. Backup selected records into INV_SCAN_Recount
SET @insert_query = CONCAT(
        'INSERT INTO INV_SCAN_Recount (count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, ',
        'bin_avail, bin_alloc, qty_avail, qty_alloc, line_status, reason, actual_count, cnt_source, ',
        'first_count, inv_scad_id, old_qty, host_qty, recount_flag, assign_to) ',
        'SELECT count_num, count_line, userId, whse_loc, bin_type, shadow, qty, uom, bin_avail, bin_alloc, ',
        'qty_avail, qty_alloc, line_status, reason, actual_count, cnt_source, first_count, inv_scad_id, qty AS old_qty, ',
        'host_qty, recount_flag, assign_to FROM INV_SCAN ',
        'WHERE CONCAT(TRIM(whse_loc), '':'', TRIM(shadow)) IN (', p_selected_parts, ') ',
        'AND count_num = ', p_scan_count_num
);
    PREPARE stmt FROM @insert_query;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;

-- 2. Update recount_flag = 1 in both tables
SET @sql1 = CONCAT(
        'UPDATE INV_SCAN_Recount SET recount_flag = 1 WHERE CONCAT(TRIM(whse_loc), '':'', TRIM(shadow)) IN (',
        p_selected_parts, ') AND count_num = ', p_scan_count_num
    );
PREPARE stmt FROM @sql1;

EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql2 = CONCAT(
        'UPDATE INV_SCAN SET recount_flag = 1 WHERE CONCAT(TRIM(whse_loc), '':'', TRIM(shadow)) IN (',
        p_selected_parts, ') AND count_num = ', p_scan_count_num
    );
PREPARE stmt FROM @sql2;

EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Reset qty = 0
SET @sql3 = CONCAT(
        'UPDATE INV_SCAN_Recount SET qty = 0 WHERE CONCAT(TRIM(whse_loc), '':'', TRIM(shadow)) IN (',
        p_selected_parts, ') AND count_num = ', p_scan_count_num
    );
PREPARE stmt FROM @sql3;

EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql4 = CONCAT(
        'UPDATE INV_SCAN SET qty = 0 WHERE CONCAT(TRIM(whse_loc), '':'', TRIM(shadow)) IN (',
        p_selected_parts, ') AND count_num = ', p_scan_count_num
    );
PREPARE stmt FROM @sql4;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;

-- 4. Loop through p_parts_counts string (e.g. 'Q B 26:5385:1,Q B 32:22425:2')
WHILE LENGTH(p_parts_counts) > 0 DO
SET v_comma_pos = LOCATE(',', p_parts_counts);

IF v_comma_pos > 0 THEN
SET v_pair = TRIM( SUBSTRING( p_parts_counts, 1, v_comma_pos - 1 ) );

SET p_parts_counts = SUBSTRING( p_parts_counts, v_comma_pos + 1 );

ELSE SET v_pair = TRIM(p_parts_counts);

SET p_parts_counts = '';
END IF;

IF v_pair IS NOT NULL
AND v_pair <> '' THEN
-- Extract components (whse_loc:shadow:qty)
SET
    v_key = TRIM(
        SUBSTRING_INDEX(v_pair, ':', 1)
    );

SET
    v_shadow = TRIM(
        SUBSTRING_INDEX(
            SUBSTRING_INDEX(v_pair, ':', 2),
            ':',
            -1
        )
    );

SET v_qty = TRIM( SUBSTRING_INDEX(v_pair, ':', -1) );

-- Update INV_SCAN
SET
    @sql5 = CONCAT(
        'UPDATE INV_SCAN SET qty = ',
        v_qty,
        ' WHERE count_num = ',
        p_scan_count_num,
        ' AND TRIM(whse_loc) = ''',
        v_key,
        ''' AND TRIM(shadow) = ''',
        v_shadow,
        ''''
    );
PREPARE stmt FROM @sql5;

EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update INV_SCAN_Recount
SET
    @sql6 = CONCAT(
        'UPDATE INV_SCAN_Recount SET qty = ',
        v_qty,
        ' WHERE count_num = ',
        p_scan_count_num,
        ' AND TRIM(whse_loc) = ''',
        v_key,
        ''' AND TRIM(shadow) = ''',
        v_shadow,
        ''''
    );
PREPARE stmt FROM @sql6;

EXECUTE stmt;
DEALLOCATE PREPARE stmt;
-- Update inv_schedule_parts
SET
    @sql7 = CONCAT(
        'UPDATE inv_schedule_parts SET recount_flag = 1 ',
        'WHERE inv_batch_id = ',
        p_scan_count_num,
        ' AND TRIM(wb_location) = ''',
        v_key,
        ''' AND TRIM(shadow_number) = ''',
        v_shadow,
        ''''
    );
PREPARE stmt FROM @sql7;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;
END IF;
END WHILE;

-- 5. Update statuses
UPDATE INV_SCAD SET count_status = p_count_status
    WHERE count_num = p_scan_count_num;

UPDATE INV_BATCH SET count_status = p_count_status
    WHERE count_num = p_scan_count_num;
END $$

DELIMITER ;
