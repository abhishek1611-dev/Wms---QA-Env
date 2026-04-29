DROP PROCEDURE IF EXISTS sp_updatePartsForRecountApprove   ;
DELIMITER $$
CREATE PROCEDURE `sp_updatePartsForRecountApprove`(
	IN `p_scan_count_num` INT,
	IN `p_count_status` INT,
	IN `p_selected_parts` TEXT
)

BEGIN       

SET
    @update_flag_query_inv_scan = CONCAT(
        "UPDATE INV_SCAN SET recount_flag = 0 , new_recount_qty = 0  where CONCAT(trim(whse_loc),':',trim(shadow)) in(",
        p_selected_parts,
        ") and count_num=",
        p_scan_count_num
    );

    PREPARE stmt FROM @update_flag_query_inv_scan;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;



SET @update_flag_query_inv_scan_recount = CONCAT("UPDATE INV_SCAN_Recount SET recount_flag = 1, is_approved = 1 where CONCAT(trim(whse_loc),':',trim(shadow)) in(",p_selected_parts,") and count_num=",p_scan_count_num);

    PREPARE stmt FROM @update_flag_query_inv_scan_recount;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;

-- New: Reset recount_flag = 0 in inv_schedule_parts
SET
    @update_flag_query_inv_schedule_parts = CONCAT(
        "UPDATE inv_schedule_parts SET recount_flag = 0 ",
        "WHERE CONCAT(TRIM(wb_location),':',TRIM(shadow_number)) IN (",
        p_selected_parts,
        ") AND inv_batch_id = ",
        p_scan_count_num
    );

PREPARE stmt FROM @update_flag_query_inv_schedule_parts;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;
    UPDATE `INV_BATCH` 
    SET count_status = CASE WHEN (SELECT count(*) FROM INV_SCAN WHERE recount_flag = 1 and count_num=p_scan_count_num)>0 THEN  5 ELSE  4 END 
    WHERE count_num = p_scan_count_num;
END$$
DELIMITER ;