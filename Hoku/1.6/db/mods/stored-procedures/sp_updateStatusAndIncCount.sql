DROP PROCEDURE IF EXISTS sp_updateStatusAndIncCount ;

DELIMITER $$
CREATE  PROCEDURE `sp_updateStatusAndIncCount`(IN countnum INT)
BEGIN    
 
        update INV_SCAD
        set
            scanned_count = (select sum(qty) from INV_SCAN ic where ic.inv_scad_id=id)
        where
            count_num = countnum
            and date(create_date) = DATE(NOW());

        update INV_SCAD
        set 
            remaining_count = per_count - scanned_count
        where
            count_num = countnum
            and date(create_date) = DATE(NOW());

        update INV_SCAD
        set
            count_status = 2
        where
            count_num = countnum
        and date(create_date) = DATE(NOW());

        UPDATE INV_BATCH SET count_status = 2 WHERE count_num = countnum;
        
     
     select ROW_COUNT() as rc;

END$$
DELIMITER ;






