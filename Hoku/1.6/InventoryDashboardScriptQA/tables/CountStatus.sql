
DROP TABLE IF EXISTS `CountStatus`;

CREATE TABLE `CountStatus` (
  `StatusID` int DEFAULT NULL,
  `Description` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `CountStatus` (`StatusID`, `Description`) VALUES
(0, 'Being Created'),
(1, 'Approved to Count'),
(2, 'Being Counted'),
(3, 'Awaiting Review'),
(4, 'Review'),
(5, 'Recount'),
(6, 'Updating'),
(7, 'Sending to Host'),
(8, 'Error Sending to Host'),
(9, 'Complete');