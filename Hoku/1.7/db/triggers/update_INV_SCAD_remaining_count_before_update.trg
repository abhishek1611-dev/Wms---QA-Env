
DROP TRIGGER IF EXISTS update_INV_SCAD_remaining_count_before_update;

DELIMITER //

CREATE TRIGGER update_INV_SCAD_remaining_count_before_update
AFTER UPDATE ON INV_SCAN
FOR EACH ROW
BEGIN
    UPDATE INV_SCAD scad
    SET scad.scanned_count = (
        SELECT SUM(qty) 
        FROM INV_SCAN s 
        WHERE s.inv_scad_id = scad.id
    )
    WHERE scad.id = NEW.inv_scad_id; 
END //

DELIMITER ;
