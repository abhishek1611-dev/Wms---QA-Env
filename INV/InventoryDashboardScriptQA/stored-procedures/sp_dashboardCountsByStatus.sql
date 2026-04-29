DROP PROCEDURE IF EXISTS sp_dashboardCountsByStatus;
DELIMITER $$

CREATE PROCEDURE `sp_dashboardCountsByStatus`(
	IN `p_start_date` VARCHAR(50),
	IN `p_end_date` VARCHAR(50),
	IN `p_company` INT,
	IN `p_searchtext` INT
)
BEGIN
DECLARE inprogress INT DEFAULT 0;
    DECLARE recount INT DEFAULT 0;
    DECLARE count_error INT DEFAULT 0;
    DECLARE upcoming INT DEFAULT 0;
    DECLARE complete INT DEFAULT 0;
    DECLARE total INT DEFAULT 0;

    -- Count In Progress
    SELECT COUNT(ib.count_num) INTO inprogress
    FROM INV_SCAD ib
    JOIN Occurance oc ON ib.count_type = oc.CountID
    JOIN CountStatus cs ON ib.count_status = cs.StatusID
    WHERE ib.company = p_company 
      AND cs.StatusID IN (0, 1, 2, 3, 4)
      AND ib.create_date BETWEEN CAST(p_start_date AS DATE) AND CAST(p_end_date AS DATE)
      AND (ib.count_num LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.count_name LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.company LIKE CONCAT('%', p_searchtext, '%') 
           OR cs.Description LIKE CONCAT('%', p_searchtext, '%') 
           OR oc.Description LIKE CONCAT('%', p_searchtext, '%'));

    -- Count Recount
    SELECT COUNT(ib.count_num) INTO recount
    FROM INV_SCAD ib
    JOIN Occurance oc ON ib.count_type = oc.CountID
    JOIN CountStatus cs ON ib.count_status = cs.StatusID
    WHERE ib.company = p_company 
      AND cs.StatusID IN (5)
      AND ib.create_date BETWEEN CAST(p_start_date AS DATE) AND CAST(p_end_date AS DATE)
      AND (ib.count_num LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.count_name LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.company LIKE CONCAT('%', p_searchtext, '%') 
           OR cs.Description LIKE CONCAT('%', p_searchtext, '%') 
           OR oc.Description LIKE CONCAT('%', p_searchtext, '%'));

    -- Count Errors
    SELECT COUNT(ib.count_num) INTO count_error
    FROM INV_SCAD ib
    JOIN Occurance oc ON ib.count_type = oc.CountID
    JOIN CountStatus cs ON ib.count_status = cs.StatusID
    WHERE ib.company = p_company 
      AND cs.StatusID IN (8)
      AND ib.create_date BETWEEN CAST(p_start_date AS DATE) AND CAST(p_end_date AS DATE)
      AND (ib.count_num LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.count_name LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.company LIKE CONCAT('%', p_searchtext, '%') 
           OR cs.Description LIKE CONCAT('%', p_searchtext, '%') 
           OR oc.Description LIKE CONCAT('%', p_searchtext, '%'));

    -- Count Upcoming
    SELECT COUNT(ib.count_num) INTO upcoming
    FROM INV_SCAD ib
    WHERE ib.company = p_company 
      AND ib.create_date > CAST(p_start_date AS DATE);

    -- Count Complete
    SELECT COUNT(ib.count_num) INTO complete
    FROM INV_SCAD ib
    JOIN Occurance oc ON ib.count_type = oc.CountID
    JOIN CountStatus cs ON ib.count_status = cs.StatusID
    WHERE ib.company = p_company 
      AND cs.StatusID IN (9)
      AND ib.create_date BETWEEN CAST(p_start_date AS DATE) AND CAST(p_end_date AS DATE)
      AND (ib.count_num LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.count_name LIKE CONCAT('%', p_searchtext, '%') 
           OR ib.company LIKE CONCAT('%', p_searchtext, '%') 
           OR cs.Description LIKE CONCAT('%', p_searchtext, '%') 
           OR oc.Description LIKE CONCAT('%', p_searchtext, '%'));

    -- Total Count
    SELECT COUNT(ib.count_num) INTO total
    FROM INV_SCAD ib
    WHERE ib.company = p_company 
      AND ib.create_date BETWEEN CAST(p_start_date AS DATE) AND CAST(p_end_date AS DATE);

    -- Return the counts as a single result set.
    SELECT inprogress AS InProgress,
           recount AS Recount,
           count_error AS CountError,
upcoming AS Upcoming,
           complete AS Complete,
           total AS Total;
END$$

DELIMITER ;