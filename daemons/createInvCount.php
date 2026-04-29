<?php
// echo get_cfg_var('wmsdir');
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}
//error_reporting(0);

if (get_cfg_var('wmsdir') !== false)
    $wmsDir = get_cfg_var('wmsdir');
else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

// echo get_cfg_var('wmsdir');


// $wmsDir = "/var/www/wms";

require("{$wmsDir}/config.php");
$SRVPHP = "{$wmsServer}/srv_hdr.php";
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/wr_log.php");

error_reporting(E_ALL);
$db = new WMS_DB();

echo "<pre>";

// $current_date = date("Y-m-d");
$current_date = date("Y-m-d", strtotime("+2 day")); // Simulate tomorrow's date

// $current_date = date("Y-m-d", strtotime("+2 day"));

$SQL = <<<SQL
SELECT * FROM  `INV_BATCH`  WHERE DATE(create_date) = '$current_date';
SQL;

$batch_records = $db->gData($SQL);

if (!empty($batch_records)) {
    $SQL = <<<SQL
    UPDATE  `INV_BATCH`  
    SET is_cron_available = 0 
    WHERE DATE(create_date) = '$current_date';
    
SQL;
    $db->Update($SQL);
    echo "Updated records in  `INV_BATCH`  where create_date = '$current_date'.\n";
} else {
    echo "No matching records found in  `INV_BATCH`  for date: $current_date.\n";
}

$SQL = <<<SQL
SELECT * FROM `INV_SCAD` WHERE DATE(create_date) = '$current_date';
SQL;

$scad_records = $db->gData($SQL);

if (!empty($scad_records)) {
    $SQL = <<<SQL
    UPDATE `INV_SCAD` 
    SET is_cron_available = 0 
    WHERE DATE(create_date) = '$current_date';
SQL;
    $db->Update($SQL);
    echo "Updated records in `INV_SCAD` where create_date = '$current_date'.\n";
} else {
    echo "No matching records found in `INV_SCAD` for date: $current_date.\n";
}



// Fetch inv_scheduler_id and count_type from INV_BATCH where is_cron_available = 0 and date matches
$SQL = <<<SQL
SELECT inv_scheduler_id, count_type FROM `INV_BATCH` WHERE is_cron_available = 0 AND DATE(create_date) = '$current_date';
SQL;

$records = $db->gData($SQL);


foreach ($records as $record) {
    $inv_scheduler_id = $record['inv_scheduler_id'];
    $count_type = $record['count_type'];

    if ($count_type > 1) {
        $count_num = $inv_scheduler_id;

        // Calculate the count of records where is_cron_available = 0 for this inv_scheduler_id
        $count_zero_sql = "SELECT COUNT(*) AS zero_count FROM `INV_BATCH` WHERE inv_scheduler_id = '$inv_scheduler_id' AND is_cron_available = 0;";
        $zero_count_result = $db->gData($count_zero_sql);
        $zero_count = isset($zero_count_result[1]['zero_count']) ? intval($zero_count_result[1]['zero_count']) : 0;

        // Update the available_open_count in INV_Scheduler with the calculated zero_count
        $available_open_count = "UPDATE `INV_Scheduler` SET available_open_count = $zero_count WHERE count_num = '$inv_scheduler_id';";
        $db->Update($available_open_count);
        echo "Updated available_open_count in `INV_Scheduler` for count_num: $inv_scheduler_id with zero_count: $zero_count.\n";


        $total_open_count = "SELECT available_open_count,total_open_count FROM `INV_Scheduler` WHERE count_num = '$inv_scheduler_id'";
        $total_open_count = $db->gData($total_open_count);

        $total_open = isset($total_open_count[1]['total_open_count']) ? (int)$total_open_count[1]['total_open_count'] : 0;
        $available_open = isset($total_open_count[1]['available_open_count']) ? (int)$total_open_count[1]['available_open_count'] : 0;

        $pending_open_batches = $total_open - $available_open;

        // Update the pending_open_batches in INV_Scheduler with the calculated zero_count
        $update_sql = "UPDATE `INV_Scheduler` SET pending_open_batches = $pending_open_batches WHERE count_num = '$inv_scheduler_id';";
        $db->Update($update_sql);
        echo "Updated pending_open_batches in `INV_Scheduler` for count_num: $inv_scheduler_id with zero_count: $zero_count.\n";
    }
}

echo "All updates completed.\n";


?>