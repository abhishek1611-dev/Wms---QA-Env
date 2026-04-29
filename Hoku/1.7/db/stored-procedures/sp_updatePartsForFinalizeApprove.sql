
DROP PROCEDURE IF EXISTS sp_updatePartsForFinalizeApprove;
DELIMITER $$

CREATE PROCEDURE `sp_updatePartsForFinalizeApprove`(
    IN p_scan_count_num INT,
    IN p_count_status INT,
    IN p_selected_parts TEXT
)
BEGIN

SET @update_flag_query_inv_scan = CONCAT("UPDATE INV_SCAN SET is_approved = 1,recount_flag = 0,count_status = 9 where CONCAT(trim(whse_loc),':',trim(shadow)) in(",p_selected_parts,") and count_num=",p_scan_count_num);

    PREPARE stmt FROM @update_flag_query_inv_scan;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;



    UPDATE `INV_BATCH` 
    SET count_status = CASE WHEN (SELECT count(*) FROM INV_SCAN WHERE recount_flag = 1 and count_num=p_scan_count_num )>0 THEN  5 ELSE  4 END 
    WHERE count_num = p_scan_count_num;
    UPDATE `INV_BATCH` 
    SET count_status =  CASE WHEN (SELECT count(*) FROM INV_SCAN WHERE is_approved = 0 and count_num=p_scan_count_num )>0 THEN  4 ELSE  9 END 
    WHERE count_num = p_scan_count_num;

     UPDATE `INV_SCAD` 
    SET count_status = CASE WHEN (SELECT count(*) FROM INV_SCAN WHERE recount_flag = 1 and count_num=p_scan_count_num )>0 THEN  5 ELSE  4 END 
    WHERE count_num = p_scan_count_num;
    UPDATE `INV_SCAD` 
    SET count_status =  CASE WHEN (SELECT count(*) FROM INV_SCAN WHERE is_approved = 0 and count_num=p_scan_count_num )>0 THEN  4 ELSE  9 END 
    WHERE count_num = p_scan_count_num;
END$$
DELIMITER ;
