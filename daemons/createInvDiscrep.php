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
function setRData($var, $fld, $def = "")
{
    return (is_array($var) && isset($var[$fld])) ? $var[$fld] : $def;
}
    


// //echo get_cfg_var('wmsdir');


// $wmsDir = "/var/www/wms";

require("{$wmsDir}/config.php");
$SRVPHP = "{$wmsServer}/srv_hdr.php";
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/wr_log.php");
require_once("{$wmsInclude}/restSrv.php");


error_reporting(E_ALL);
$db = new WMS_DB();

echo "<pre>";
$current_date = date("Y-m-d");
$SQL = "SELECT * FROM `INV_DISCREP`";
$inv_discrep_records = $db->gData($SQL);




// Initialize final data
$finalData = [];

foreach ($inv_discrep_records as $index => $row) {
    $hostcomp      = setRData($row, 'company', 0);
    $shadowNumber  = setRData($row, 'shadow', 0);

    // Convert host company to internal company number
    $company = convert_comp($hostcomp);

    // Check if company is valid
    if ($company < 1) {
        echo "Error: Invalid company at data row <b>#".($index+1)."</b> (Value: '<b>{$hostcomp}</b>')" . "<br>";
        continue;
    }

    // Validate shadow number
    $partInfo = get_PartNumberInfo($db, $shadowNumber);
    if (empty($partInfo)) {
        echo "Error: Invalid shadow Number at data row <b>#".($index+1)."</b> (Value: '<b>{$shadowNumber}</b>')" . "<br>";
        continue;
    }

    // Store valid record
    $finalData[$company][] = [
        0 => $company,
        1 => $shadowNumber
    ];
}

// Get first company number
$distinctCompanies = array_keys($finalData);
$company_number = setRData($distinctCompanies, 0, null);

// Format shadow data for current company
$formattedShadow = setRData($finalData, $company_number, []);

// Calculate actual discrepancy count
$shadow_number_discrep = count($formattedShadow);

// Generate count name
$count_name = "Discrepancy-" . date("M-d-Y");

// Validation and processing
if ($company_number && $shadow_number_discrep > 0) {
    $wmsIp = $_SERVER['HTTP_HOST'];
    $wmsServer = setRData($_SESSION['wms'], 'wmsServer', '');
    $CreateBatchCount_srv = "http://{$wmsIp}{$wmsServer}/CreateBatchCount_srv.php";

    $shadow_data_grouped = [
        $company_number => $formattedShadow
    ];

$SQL = "SELECT WEB_USERS.user_id 
        FROM WEB_USERS
        INNER JOIN INV_DISCREP
          ON WEB_USERS.company_num = INV_DISCREP.company
        WHERE INV_DISCREP.company = '$company_number'
        LIMIT 1";  

$result = $db->gData($SQL);

// Get the first (and only) user_id
$user_id = isset($result[1]['user_id']) ? $result[1]['user_id'] : 'Unknown User';


// Get first user_id (if exists)
    $req = [
        "action" => "createSchedule",
        "countDetails" => [
            "count_name"        => $count_name,
            "company"           => $company_number,
            "create_by"         => $user_id,
            "count_type"        => 1,
            "by_bin_or_part"    => 1,
            "create_date"       => (new DateTime())->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
            "due_date"          => (new DateTime())->setTime(0, 0, 0)->format('Y-m-d H:i:s'),
            "percount"          => 0,
            "maxCount"          => 0,
            "count_status"      => 0,
            'shadow_number_discrep' => $shadow_data_grouped,
            'isExcelInsert'     => true,
            'isInvDiscrep'      => true
        ]
    ];

    $result = restSrv($CreateBatchCount_srv, $req);
    $invBatches = json_decode($result, true);
    $no_of_data_inserted = isset($invBatches['records_created']) ? $invBatches['records_created'] : 0;

    echo "✅ Inventory Discrepancy Cron Run Successfully. Records inserted: <b>{$no_of_data_inserted}</b><br>";
} else {
    echo "<h4>⚠️ Skipping execution: conditions not met (No valid shadows or company)</h4>";
}




function get_PartNumberInfo($db, $shadow_number)
{
    $ret = [];
    $shadow_number = addslashes($shadow_number); // Safe escaping
    $SQL = "SELECT * FROM PARTS WHERE shadow_number = '{$shadow_number}'";

    $db->query($SQL);
    while ($db->next_record()) {
        foreach ($db->Record as $key => $data) {
            if (!is_numeric($key)) {
                $ret[$key] = $data;
            }
        }
    }

    return $ret;
}



function convert_comp($hostcomp)
{
    global $RESTSRV;
    $wmsIp = $_SERVER['HTTP_HOST'];
        $wmsServer = $_SESSION['wms']['wmsServer'];
        $RESTSRV = "http://{$wmsIp}{$wmsServer}/COMPANY_srv.php";
        
    $r = array("action" => "convert", "host_company" => $hostcomp);
    $rc = restSrv($RESTSRV, $r);
    $w = (json_decode($rc, true));
    $ret = $w["company_number"];
    if ($ret == "") $ret = 0;
    return $ret;
} 

?>