DROP TABLE IF EXISTS `AssignUser_Count`;

CREATE TABLE `AssignUser_Count` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company` varchar(255) DEFAULT NULL,
  `count_num` int DEFAULT NULL,
  `user_id` varchar(255) DEFAULT NULL,
  `create_date` datetime DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `first_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
);
