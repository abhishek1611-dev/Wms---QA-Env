<?php

// Load WMS environment
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

if (get_cfg_var('wmsdir') !== false)
    $wmsDir = get_cfg_var('wmsdir');
else {
    echo "WMS System is not Configured\n";
    exit;
}

require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/wr_log.php");

error_reporting(E_ALL);

$db = new WMS_DB();

echo "<pre>";
echo "===== Overall Activity Cron Started =====\n";

// $activity_date = date("Y-m-d", strtotime("-1 day"));
$activity_date = "2026-04-02";

echo "Processing Date: $activity_date\n\n";

/* =========================================================
   COUNTERS
========================================================= */

$parthist_insert = 0;
$parthist_skip   = 0;

$inv_insert = 0;
$inv_skip   = 0;


/* =========================================================
   STEP 1: PROCESS PARTHIST
========================================================= */

echo "Processing PARTHIST Data...\n";

$SQL = <<<SQL
SELECT
    paud_company AS company_id,
    paud_user AS user_id,
    paud_type AS activity_type,
    DATE(paud_date) AS activity_date,
    HOUR(paud_date) AS activity_hour,
    COUNT(*) AS parts_scanned,
    SUM(paud_qty) AS part_qty_scanned,
    COUNT(*) AS parts_per_hour,
    SUM(paud_qty) AS pieces_per_hour,
    COUNT(*) AS scans_per_hour
FROM PARTHIST
WHERE DATE(paud_date) = '$activity_date'
GROUP BY
    paud_company,
    paud_user,
    paud_type,
    DATE(paud_date),
    HOUR(paud_date)
ORDER BY activity_hour
SQL;

$records = $db->gData($SQL);

if (!empty($records)) {

    foreach ($records as $rec) {

        $company_id    = $rec['company_id'];
        $user_id       = $rec['user_id'];
        $activity_type = $rec['activity_type'];
        $activity_date = $rec['activity_date'];
        $activity_hour = $rec['activity_hour'];

        $parts_scanned    = $rec['parts_scanned'];
        $part_qty_scanned = $rec['part_qty_scanned'];
        $parts_per_hour   = $rec['parts_per_hour'];
        $pieces_per_hour  = $rec['pieces_per_hour'];
        $scans_per_hour   = $rec['scans_per_hour'];

        // Duplicate Check
        $CHECK_SQL = <<<SQL
SELECT id FROM USER_ACTIVITY
WHERE company = '$company_id'
AND user_id = '$user_id'
AND activity_type = '$activity_type'
AND activity_date = '$activity_date'
AND activity_hour = '$activity_hour'
SQL;

        $check = $db->gData($CHECK_SQL);

        if (!empty($check)) {
            $parthist_skip++;
            continue;
        }

        // Insert
        $INSERT_SQL = <<<SQL
INSERT INTO USER_ACTIVITY
(
    company,
    user_id,
    activity_type,
    activity_date,
    activity_hour,
    parts_scanned,
    part_qty_scanned
  
)
VALUES
(
    '$company_id',
    '$user_id',
    '$activity_type',
    '$activity_date',
    '$activity_hour',
    '$parts_scanned',
    '$part_qty_scanned'
   
)
SQL;

        $db->Update($INSERT_SQL);
        $parthist_insert++;
    }
} else {
    echo "No PARTHIST data found.\n";
}


/* =========================================================
   STEP 2: PROCESS INV_SCAN
========================================================= */



echo "\nProcessing INV_SCAN Data...\n";

/* =========================================
   STEP 1 : GET INV_SCAN DATA
========================================= */

$INV_SQL = <<<SQL
SELECT
    userId AS user_id,
    count_num,
    DATE(date_counted) AS activity_date,
    HOUR(date_counted) AS activity_hour,
    COUNT(*) AS parts_scanned,
    SUM(qty) AS part_qty_scanned,
    COUNT(*) AS parts_per_hour,
    SUM(qty) AS pieces_per_hour,
    COUNT(*) AS scans_per_hour
FROM INV_SCAN
WHERE DATE(date_counted) = '$activity_date'
GROUP BY
    userId,
    DATE(date_counted),
    HOUR(date_counted)
ORDER BY activity_hour
SQL;

$inv_records = $db->gData($INV_SQL);






// =========================================
// STEP 1 : GET count_num (multiple)
// =========================================

$SQL_BATCH = <<<SQL
SELECT DISTINCT inv_batch_id AS count_num
FROM inv_schedule_parts
WHERE DATE(created_at) = '$activity_date'
SQL;

$batch_data_count_num = $db->gData($SQL_BATCH);

$count_nums = [];

/* Get unique count_num */
if (!empty($batch_data_count_num)) {
    foreach ($batch_data_count_num as $row) {
        if (!empty($row['count_num'])) {
            $count_nums[] = $row['count_num'];
        }
    }
}

// =========================================
// STEP 2 : GET batch totals for ALL count_num
// =========================================

$batch_totals = [];

if (!empty($count_nums)) {

    $batch_list = implode(",", $count_nums);

    $SQL_BATCH_TOTAL = <<<SQL
SELECT
    inv_batch_id AS count_num,
    COUNT(*) AS total_parts,
    SUM(qty) AS total_parts_qty
FROM inv_schedule_parts
WHERE inv_batch_id IN ($batch_list)
GROUP BY inv_batch_id
SQL;

    $inv_scheduler_data = $db->gData($SQL_BATCH_TOTAL);

    if (!empty($inv_scheduler_data)) {
        foreach ($inv_scheduler_data as $row) {
            $batch_totals[$row['count_num']] = [
                'total_parts' => $row['total_parts'],
                'total_parts_qty' => $row['total_parts_qty']
            ];
        }
    }


    //get error and error_resolved for the count_nums

     $SQL_BATCH_TOTAL = <<<SQL
SELECT
    count_num AS count_num,
    
    SUM(error_recount) AS error_recount,
    SUM(error_recount_resolved) AS error_recount_resolved
FROM INV_BATCH
WHERE count_num IN ($batch_list)
GROUP BY count_num
SQL;

    $inv_error_data = $db->gData($SQL_BATCH_TOTAL);

    if (!empty($inv_error_data)) {
        foreach ($inv_error_data as $row) {
            $batch_totals1[$row['count_num']] = [
                'error_recount' => $row['error_recount'],
                'error_recount_resolved' => $row['error_recount_resolved']
            ];
        }
    }
}

// =========================================
// STEP 3 : INITIALIZE COUNTERS
// =========================================

$total_parts_scanned = 0;
$total_part_qty_scanned = 0;

$total_parts = 0;
$total_parts_qty = 0;

$error_recount = 0;
$error_recount_resolved = 0;
// =========================================
// STEP 4 : CALCULATE SCANNED TOTALS
// =========================================

if (!empty($inv_records)) {
    foreach ($inv_records as $row) {
        $total_parts_scanned += $row['parts_scanned'];
        $total_part_qty_scanned += $row['part_qty_scanned'];
    }
}

// =========================================
// STEP 5 : CALCULATE TOTAL PARTS (ALL count_num)
// =========================================

if (!empty($batch_totals)) {
    foreach ($batch_totals as $count_num => $batch) {
        $total_parts += $batch['total_parts'];
        $total_parts_qty += $batch['total_parts_qty'];
    }
}
if (!empty($batch_totals1)) {
    foreach ($batch_totals1 as $count_num => $batch) {
        $error_recount += $batch['error_recount'];
        $error_recount_resolved += $batch['error_recount_resolved'];
    }
}
// =========================================
// STEP 6 : CALCULATE NOT SCANNED
// =========================================

$parts_not_scanned = $total_parts - $total_parts_scanned;
$part_qty_not_scanned = $total_parts_qty - $total_part_qty_scanned;





/* =========================================
   STEP 2 : GET COUNT_NUM FROM inv_schedule_parts
========================================= */



$SQL_BATCH = <<<SQL
SELECT DISTINCT inv_batch_id AS count_num
FROM inv_schedule_parts
WHERE DATE(created_at) = '$activity_date'
SQL;


$batch_data = $db->gData($SQL_BATCH);

$count_nums = [];

if (!empty($batch_data)) {
    foreach ($batch_data as $row) {
        $count_nums[] = $row['count_num'];
    }
}


/* =========================================
   STEP 3 : CALCULATE ACCURACY
========================================= */

$accuracy = 0;
$variance_total_qty = 0;
$variance_total_parts = 0;
$not_scanned_used = false;
foreach ($count_nums as $count_num) {

    /* ===============================
       EXPECTED PARTS QTY
    =============================== */

    $SQL_PARTS_QTY = <<<SQL
SELECT SUM(qty) AS total_parts_qty
FROM inv_schedule_parts
WHERE inv_batch_id = '$count_num'
SQL;

    $parts_qty_data = $db->gData($SQL_PARTS_QTY);
    $total_parts_qty = !empty($parts_qty_data) ? $parts_qty_data[1]['total_parts_qty'] : 0;


    /* ===============================
       SCANNED PARTS QTY
    =============================== */

    $SQL_SCAN_QTY = <<<SQL
SELECT SUM(qty) AS total_scans_qty
FROM INV_SCAN
WHERE count_num = '$count_num'
AND DATE(date_counted) = '$activity_date'
SQL;

    $scan_qty_data = $db->gData($SQL_SCAN_QTY);
    $total_scans_qty = !empty($scan_qty_data) ? $scan_qty_data[1]['total_scans_qty'] : 0;


    /* ===============================
       VARIANCE QTY
    =============================== */

    $variance_total_qty += ($total_parts_qty - $total_scans_qty);



    /* ===============================
       EXPECTED PARTS COUNT
    =============================== */

    $SQL_PARTS = <<<SQL
SELECT COUNT(*) AS total_parts
FROM inv_schedule_parts
WHERE inv_batch_id = '$count_num'
SQL;

    $parts_data = $db->gData($SQL_PARTS);
    $total_parts = !empty($parts_data) ? $parts_data[1]['total_parts'] : 0;



    /* ===============================
       SCANNED PARTS COUNT
    =============================== */

    $SQL_SCANS = <<<SQL
SELECT COUNT(*) AS total_scans
FROM INV_SCAN
WHERE count_num = '$count_num'
AND DATE(date_counted) = '$activity_date'
SQL;

    $scan_data = $db->gData($SQL_SCANS);
    $total_scans = !empty($scan_data) ? $scan_data[1]['total_scans'] : 0;



    /* ===============================
       VARIANCE PARTS
    =============================== */

    $variance_total_parts += ($total_parts - $total_scans);



    /* ===============================
       ACCURACY (existing logic)
    =============================== */

    $accuracy += abs($total_parts - $total_scans);
}


/* =========================================
   STEP 4 : INSERT INTO USER_ACTIVITY
========================================= */

$accuracy_used = false;
$used_count_nums = [];
if (!empty($inv_records)) {

    foreach ($inv_records as $rec) {

       $count_num = $rec['count_num'];
        $user_id       = $rec['user_id'];
        $activity_type = 'INV';
        $activity_date = $rec['activity_date'];
        $activity_hour = $rec['activity_hour'];

        $parts_scanned    = $rec['parts_scanned'];
        $part_qty_scanned = $rec['part_qty_scanned'];
        $parts_per_hour   = $rec['parts_per_hour'];
        $pieces_per_hour  = $rec['pieces_per_hour'];
        $scans_per_hour   = $rec['scans_per_hour'];

   // ✅ Only assign once per count_num
    // ✅ ALWAYS reset first
        $error_recount = 0;
        $error_recount_resolved = 0;

        // ✅ Only first occurrence gets value
        if (
            isset($batch_totals1[$count_num]) &&
            !isset($used_count_nums[$count_num])
        ) {
            $error_recount = $batch_totals1[$count_num]['error_recount'];
            $error_recount_resolved = $batch_totals1[$count_num]['error_recount_resolved'];

            // mark as used
            $used_count_nums[$count_num] = true;
        }
        /* Get Company ID */

        $COMPANY_SQL = "SELECT company_num FROM WEB_USERS WHERE user_id = '$user_id'";
        $company_data = $db->gData($COMPANY_SQL);

        if (empty($company_data)) {
            echo "Company not found for User: $user_id\n";
            continue;
        }

        $company_id = $company_data[1]['company_num'];


        /* Duplicate Check */

        $CHECK_SQL = <<<SQL
SELECT id
FROM USER_ACTIVITY
WHERE company = '$company_id'
AND user_id = '$user_id'
AND activity_type = '$activity_type'
AND activity_date = '$activity_date'
AND activity_hour = '$activity_hour'
SQL;

        $check = $db->gData($CHECK_SQL);

        if (!empty($check)) {
            $inv_skip++;
            continue;
        }


        /* Use accuracy only once */

        $insert_accuracy = 0;
        $insert_variance_qty = 0;
        $insert_variance_parts = 0;

        if (!$accuracy_used) {
            $insert_accuracy = $accuracy;
            $insert_variance_qty = $variance_total_qty;
            $insert_variance_parts = $variance_total_parts;
            $accuracy_used = true;
        }

        $insert_parts_not_scanned = 0;
        $insert_part_qty_not_scanned = 0;

        if (!$not_scanned_used) {

            $insert_parts_not_scanned = $parts_not_scanned;
            $insert_part_qty_not_scanned = $part_qty_not_scanned;

            $not_scanned_used = true;
        }
        /* Insert Record */

        $INSERT_SQL = <<<SQL
INSERT INTO USER_ACTIVITY
(
    company,
    user_id,
    activity_type,
    activity_date,
    activity_hour,
    parts_scanned,
    	parts_not_scanned,
    part_qty_scanned,
     part_qty_not_scanned,
     errors,
    errors_resolved
)
VALUES
(
    '$company_id',
    '$user_id',
    '$activity_type',
    '$activity_date',
    '$activity_hour',
    '$parts_scanned',
    '$insert_parts_not_scanned',
    '$part_qty_scanned',
    '$insert_part_qty_not_scanned',
    '$error_recount',
    '$error_recount_resolved'
)
SQL;

        $db->Update($INSERT_SQL);
        $inv_insert++;
    }
} else {

    echo "No INV_SCAN data found.\n";
}




/* =========================================================
   FINAL SUMMARY
========================================================= */

$total_insert = $parthist_insert + $inv_insert;
$total_skip   = $parthist_skip + $inv_skip;

echo "\n===== SUMMARY =====\n";
echo "PARTHIST Inserted : $parthist_insert\n";
echo "PARTHIST Skipped  : $parthist_skip\n\n";

echo "INV_SCAN Inserted : $inv_insert\n";
echo "INV_SCAN Skipped  : $inv_skip\n\n";

echo "Total Inserted    : $total_insert\n";
echo "Total Skipped     : $total_skip\n";

echo "===== Overall Activity Cron Completed =====\n";

// Log
$logfile = "{$wmsDir}/logs/USER_ACTIVITY_cron.log";
$log_message = "Cron completed. Date: $activity_date, PARTHIST Inserted: $parthist_insert, PARTHIST Skipped: $parthist_skip, INV Inserted: $inv_insert, INV Skipped: $inv_skip";
wr_log($logfile, $log_message);
