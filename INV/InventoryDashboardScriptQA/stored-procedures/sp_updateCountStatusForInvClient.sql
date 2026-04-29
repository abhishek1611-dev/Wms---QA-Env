
-- New code Nov 4
DROP PROCEDURE IF EXISTS sp_updateCountStatusForInvClient;
DELIMITER $$

CREATE PROCEDURE `sp_updateCountStatusForInvClient`(
    IN `p_count_num` INT,
    IN `p_status` INT
)
BEGIN

 

    -- Update INV_BATCH based on recount_flag condition
    UPDATE `INV_BATCH`
    SET count_status = CASE 
        WHEN (SELECT COUNT(*) FROM `INV_SCAN` WHERE recount_flag = 1 AND count_num = p_count_num) > 0 THEN 5
        ELSE 4 
    END
    WHERE count_num = p_count_num;

   -- Update INV_BATCH based on is_approved condition
    UPDATE `INV_BATCH`
    SET count_status = CASE 
        WHEN (SELECT COUNT(*) FROM `INV_SCAN` WHERE is_approved = 0 AND count_num = p_count_num) > 0 THEN 4
        ELSE 9 
    END
    WHERE count_num = p_count_num;


    -- Update INV_SCAD based on recount_flag condition
    UPDATE `INV_SCAD`
    SET count_status = CASE 
        WHEN (SELECT COUNT(*) FROM `INV_SCAN` WHERE recount_flag = 1 AND count_num = p_count_num) > 0 THEN 5
        ELSE 4 
    END
    WHERE count_num = p_count_num;



    
 -- Update INV_SCAD based on is_approved condition
    UPDATE `INV_SCAD`
    SET count_status = CASE 
        WHEN (SELECT COUNT(*) FROM `INV_SCAN` WHERE is_approved = 0 AND count_num = p_count_num) > 0 THEN 4
        ELSE 9 
    END
    
    WHERE count_num = p_count_num;
   
END$$

DELIMITER ;
