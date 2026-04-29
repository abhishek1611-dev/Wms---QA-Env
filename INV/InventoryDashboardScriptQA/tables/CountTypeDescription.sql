DROP TABLE IF EXISTS `CountTypeDescription`;

CREATE TABLE `CountTypeDescription` (
  `CountID` int DEFAULT NULL,
  `Description` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL
)  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




INSERT INTO `CountTypeDescription` (`CountID`, `Description`) VALUES
(0, 'Random Count'),
(1, 'Physical Inventory Count'),
(2, 'Cycle Count'),
(3, 'Discrepency Count');