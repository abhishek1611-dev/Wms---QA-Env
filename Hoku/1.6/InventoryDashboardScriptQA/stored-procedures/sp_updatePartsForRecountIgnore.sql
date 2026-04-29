DROP PROCEDURE IF EXISTS sp_updatePartsForRecountIgnore   ;
DELIMITER $$
CREATE  PROCEDURE `sp_updatePartsForRecountIgnore`(
    IN p_scan_count_num INT,
    IN p_count_status INT,
    IN p_selected_parts TEXT
)
BEGIN

SET
    @update_flag_query_inv_scan = CONCAT(
        "UPDATE INV_SCAN SET qty = 0 ,  new_recount_qty = 0  where CONCAT(trim(whse_loc),':',trim(shadow)) in(",
        p_selected_parts,
        ") and count_num=",
        p_scan_count_num
    );

    PREPARE stmt FROM @update_flag_query_inv_scan;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;


END$$
DELIMITER ;