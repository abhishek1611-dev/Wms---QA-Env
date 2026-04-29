DROP TABLE IF EXISTS `Occurance`;

CREATE TABLE `Occurance` (
  `CountID` int NOT NULL,
  `Description` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO `Occurance` (`CountID`, `Description`) VALUES
(1, 'One Time'),
(2, 'Daily'),
(3, 'Weekly'),
(4, 'Monthly'),
(5, 'Yearly');