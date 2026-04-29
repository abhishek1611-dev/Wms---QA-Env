
DROP PROCEDURE IF EXISTS sp_getAllInvSchedule;
DELIMITER $$
CREATE  PROCEDURE `sp_getAllInvSchedule`(
	IN `p_startDate` NVARCHAR(20),
	IN `p_endDate` NVARCHAR(20),
	IN `p_companyID` INT
)

BEGIN 
    SELECT
        isc.count_num AS scan_count_num,
        isc.company,
        u.username AS create_by,
        isc.*,
        CASE
    WHEN isc.per_count != isc.scanned_count
    AND DATE(isc.due_date) < DATE(NOW()) THEN 1
    ELSE 0
END AS due_date_passed,
        isc.remaining_count,
        isc.id,
        isc.scanned_count AS PartsCount,
        CONCAT(
            u.first_name,
            ' ',
            u.last_name
        ) AS create_by_name,
        cs.Description AS count_status_description,
        oc.Description AS count_type_description,
        ib.`byBinFrom`,
        ib.`byBinTo`
    FROM INV_SCAD isc
    JOIN Occurance oc ON isc.count_type = oc.CountID
    JOIN INV_BATCH ib ON ib.count_num = isc.count_num
    JOIN CountStatus cs ON isc.count_status = cs.StatusID
    LEFT JOIN WEB_USERS u ON u.user_id = isc.create_by
    WHERE isc.company = p_companyID
      AND (
          isc.create_date BETWEEN DATE(p_startDate) AND DATE(p_endDate)
      )
    ORDER BY scan_count_num DESC;  -- Sort by scan_count_num in descending order
END$$

DELIMITER ;  