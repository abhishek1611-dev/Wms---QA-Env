
DROP PROCEDURE IF EXISTS sp_manageInvUsers;
DELIMITER $$

CREATE PROCEDURE `sp_manageInvUsers`(
    IN `p_count_num` INT,
    IN `p_userId` VARCHAR(50),
    IN `p_last_bin` VARCHAR(50),
    IN `p_last_part` VARCHAR(50),
    IN `p_last_part_pl` VARCHAR(50),
    IN `p_scan_count` INT,
    IN `p_qty_count` INT,
    IN `p_user_status` INT
)

BEGIN
    DECLARE existing_count INT;

    -- Check if the record already exists
    SELECT COUNT(*) INTO existing_count
    FROM INV_USERS
    WHERE count_num = p_count_num AND userId = p_userId;

    IF existing_count > 0 THEN
        -- Update existing record
        UPDATE INV_USERS
        SET 
            last_bin = CASE WHEN p_last_bin='None' THEN last_bin ELSE p_last_bin END,
            last_part = CASE WHEN p_last_part ='None' THEN last_part ELSE p_last_part END,
            last_part_pl = CASE WHEN p_last_part_pl ='None' THEN last_part_pl ELSE p_last_part_pl END,
            last_access = NOW(),
            scan_count = scan_count + p_scan_count,
            qty_count = qty_count + p_qty_count,
            user_status = p_user_status
        WHERE count_num = p_count_num AND userId = p_userId;
    ELSE
        -- Insert new record
        INSERT INTO INV_USERS (count_num, userId, last_bin, last_access, scan_count, first_access, qty_count, user_status)
        VALUES (p_count_num, p_userId, p_last_bin, NOW(), p_scan_count, NOW(), p_qty_count, p_user_status);
    END IF;


END $$
DELIMITER ;
