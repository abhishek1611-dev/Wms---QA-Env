ALTER TABLE `INV_BATCH`
  ADD COLUMN `max_count` int DEFAULT '0',
  ADD COLUMN `by_bin_or_part` tinyint DEFAULT '0',
  ADD COLUMN `count_name` varchar(45) DEFAULT NULL,
  ADD COLUMN `total_remaining_count` int DEFAULT '0',
  ADD COLUMN `per_count` int DEFAULT '0',
  ADD COLUMN `recount_flag` int DEFAULT '0',
  ADD COLUMN `assign_to` int DEFAULT NULL,
  ADD COLUMN `scanned_count` int DEFAULT NULL,
  ADD COLUMN `reason` varchar(100) DEFAULT NULL,
  ADD COLUMN `repeat_every` varchar(50) DEFAULT NULL,
  ADD COLUMN `byBinFrom` varchar(255) DEFAULT NULL,
  ADD COLUMN `byBinTo` varchar(255) DEFAULT NULL,
  ADD COLUMN `byBinZone` varchar(255) DEFAULT NULL,
  ADD COLUMN `byPartFrom` varchar(255) DEFAULT NULL,
  ADD COLUMN `byPartTo` varchar(255) DEFAULT NULL,
  ADD COLUMN `byPartProductClass` varchar(255) DEFAULT NULL,
  ADD COLUMN `byPartPartCategory` varchar(255) DEFAULT NULL,
  ADD COLUMN `aisle` varchar(255) DEFAULT NULL,
  ADD COLUMN `section` varchar(255) DEFAULT NULL,
  ADD COLUMN `is_cron_available` int DEFAULT '0',
  ADD COLUMN `inv_scheduler_id` int DEFAULT '0',
  ADD COLUMN `byPartPLFrom` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartPLTo` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartSubLineFrom` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartSubLineTo` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartProductClassFrom` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartProductClassTo` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartPartCategoryFrom` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartPartCategoryTo` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN `byPartPLList` varchar(255) DEFAULT NULL;
  ADD COLUMN `totalBin` varchar(255) DEFAULT NULL;
  ADD COLUMN `totalParts` varchar(255) DEFAULT NULL;
  ADD COLUMN `totalPartsQty` varchar(255) DEFAULT NULL;
-- Nov 10
ALTER TABLE INV_BATCH ADD COLUMN is_deleted INT DEFAULT 0;
-- Dec 20
ALTER TABLE INV_BATCH
ADD COLUMN is_marked_as_counted_all INT DEFAULT 0;

ALTER TABLE INV_BATCH
ADD COLUMN error_recount INT DEFAULT 0,
ADD COLUMN error_recount_resolved INT DEFAULT 0;

desc `INV_BATCH`;


