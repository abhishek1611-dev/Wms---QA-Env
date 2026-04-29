<?php
$thisprogram = basename($_SERVER["PHP_SELF"]);
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

if (get_cfg_var('wmsdir') !== false)
    $wmsDir = get_cfg_var('wmsdir');
else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsDir = get_cfg_var('wmsdir');
require_once $wmsDir . "/INV/DashBordUI/getData.php";
$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1;
}
if (isset($_SESSION['wms']['UserID'])) {
    $user_id = $_SESSION['wms']['UserID'];
} else {
    $user_id = 1;
}


$ReceivingImg = $wmsHome . "/assets/images/user-analytics-dashboard/5.jpeg";
$selectedUsers = $GLOBALS['selectedUsers'];
$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];
$today = date('Y-m-d');
$view_type        = setRData($GLOBALS, 'view_type', 'daily');
$exclude_weekends = setRData($GLOBALS, 'exclude_weekends', 0);
$weekdays         = setRData($GLOBALS, 'weekdays', '2,3,4,5,6');
// If both dates are today OR empty → set last 7 days
// if (
//     $start_date == '' ||
//     $end_date == '' ||
//     ($start_date == $today && $end_date == $today)
// ) {
//     $end_date = $today;
//     $start_date = date('Y-m-d', strtotime('-6 days', strtotime($today)));
// }

// echo "<script>console.log(' Selected Users Trends: " . implode(',', $selectedUsers) . "');</script>";
// echo "<script>console.log('OverallProductivityTrends.php → Start Date: {$start_date} | End Date: {$end_date}');</script>";



require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";
 
$req = [
    "action"        => "User_DrillDown_Data",
    "selectedUsers" => $selectedUsers,
    "startDate"     => $start_date,
    "endDate"       => $end_date,
    "activity_type" => "INV",
      "view_type" => $view_type,
    "exclude_weekends" => $exclude_weekends,
    "weekdays" => $weekdays
];

$ret = restSrv($rest_url_get_batch, $req);
$overallProductivityData = json_decode($ret, true);
$avg_parts_per_hour  = 0;
$avg_pieces_per_hour = 0;
$avg_scans_per_hour  = 0;
// $accuracy_percentage = 0;

if (
    isset($overallProductivityData['status']) &&
    $overallProductivityData['status'] === 'success' &&
    isset($overallProductivityData['data'])
) {
    $avg_parts_per_hour  = $overallProductivityData['data']['avg_parts_per_hour'] ;
    $avg_pieces_per_hour = $overallProductivityData['data']['avg_pieces_per_hour'] ;
    $avg_scans_per_hour  = $overallProductivityData['data']['avg_scans_per_hour'] ;
    // $accuracy_percentage  = $overallProductivityData['data']['accuracy_percentage'] ;
}

//progress bars width calculation
$pieces = (int)$avg_pieces_per_hour;
$parts  = (int)$avg_parts_per_hour;
$scans  = (int)$avg_scans_per_hour;

$maxVal = max($pieces, $parts, $scans, 1); // avoid divide by zero

$pieces_percent = ($pieces / $maxVal) * 100;
$parts_percent  = ($parts  / $maxVal) * 100;
$scans_percent  = ($scans  / $maxVal) * 100;


$req = [
    "action" => "UserAnalyticsDetailsData",
    "companyID" => $_SESSION['wms']['company_num'],
     "startDate"     => $start_date,
    "endDate"       => $end_date,
    "activity_type" => "INV",
     "selectedUsers" => $selectedUsers,
       "view_type" => $view_type,
    "exclude_weekends" => $exclude_weekends,
    "weekdays" => $weekdays

];
$ret = restSrv($rest_url_get_batch, $req);
$allemployeesDetailsData = json_decode($ret, true);
$inventory_accuracy = isset($allemployeesDetailsData['inventory_accuracy']) 
    ? $allemployeesDetailsData['inventory_accuracy'] 
    : 0;
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory UserAnalytics</title>
    <style>
    .dashboard-card {
        border-radius: 29px;
        border: 1.5px solid #3B8DC4;
        overflow: hidden;
        background: #fff;
        transition: box-shadow .25s cubic-bezier(.4, 0, .2, 1);
        max-width: 380px;
        /* or any suitable fixed max width */
        margin: 0 auto;
        /* center horizontally */
    }

    .dashboard-card .card-header {
        background: #f8fafe;
        border-bottom: 1.4px solid #3B8DC4;
        border-radius: 16px 16px 0 0;
        font-weight: 600;
        letter-spacing: 0.01em;
        padding: 14px 18px 13px 18px;
        background: linear-gradient(180deg, #E9F3F9 -106.38%, #9BD7FF 10106.38%);
    }




    .user-analytics-receiving-body {
        padding: 15px 20px;
        font-size: 14px;
    }

    .user-analytics-receiving-time {
        margin-bottom: 15px;
        color: #333;
        text-align: center;
        font-size: 16px;
    }

    .user-analytics-receiving-hours {
        color: #1e8e3e;
        font-weight: bold;
        font-size: 16px;
        margin-left: 6px;
    }

    .user-analytics-inventory-bars {
        position: relative;
        padding-left: 10px;
    }

    .user-analytics-receiving-y-axis {
        position: absolute;
        left: 66px;
        top: 0;
        bottom: 18px;
        width: 2px;
        background: #333;
        height: 68px;
    }

    .user-analytics-receiving-row {
        display: flex;
        align-items: center;
        margin-bottom: 8px;
        font-size: 15px;
    }

    .user-analytics-receiving-label {
        width: 50px;
        color: #333;
    }

    .user-analytics-inventory-bar-container {
        flex: 1;
        height: 16px;
        background: transparent;
        margin: 0 8px;
        position: relative;
    }

    .user-analytics-inventory-bar {
        height: 100%;
        background: #34A853;
    }

    .user-analytics-receiving-value {
        width: 40px;
        font-weight: bold;
        color: #333;
        font-size: 16px;
    }

    .user-analytics-receiving-axis {
        margin-top: 10px;
        text-align: center;
        width: 225px;
        margin-left: 66px
    }

    .user-analytics-receiving-line {
        height: 2px;
        background: #333;
        margin: 5px 0;
    }

    .user-analytics-receiving-axis-label {
        font-size: 15px;
        color: #333;
    }
    </style>
</head>

<body>



    <div class=" d-flex justify-content-center mt-2 dashboard-card-chart">
        <div class="card dashboard-card shadow-sm" style="width: 100%; height: 258px;">

            <div class="card-header d-flex align-items-center">

                <img src="<?= $ReceivingImg ?>" alt="Inventory Logo"
                    style="width:40px; height:40px; margin-right:15px;">

                <span class="fw-bold" style="font-size: 1.2rem;">
                    Inventory Count
                </span>

            </div>


            <a href="<?= $wmsHome ?>/INV/UserDashboardAnalytics/UserDashboardDetails/InventoryUserAnalyticsDetails.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>&view_type=<?= urlencode($view_type) ?>&exclude_weekends=<?= urlencode($exclude_weekends) ?>&weekdays=<?= urlencode($weekdays) ?>&selectedUsers=<?= urlencode(implode(',', $selectedUsers)) ?>"
                style="text-decoration: none; cursor: pointer;">


                <div style="width:100%; display:flex; justify-content:center;">
                    <div class="row w-100">

                        <div class="user-analytics-receiving-body">

                            <!-- Dock to Shelf Time -->
                            <div class="user-analytics-receiving-time">
                                Count Accuracy
                                <span class="user-analytics-receiving-hours"><?php echo $inventory_accuracy; ?>%</span>
                            </div>

                            <!-- Bar Chart -->
                            <div class="user-analytics-inventory-bars">

                                <!-- Vertical axis line -->
                                <div class="user-analytics-receiving-y-axis"></div>

                                <!-- Pieces -->
                                <div class="user-analytics-receiving-row">
                                    <div class="user-analytics-receiving-label">Qty</div>

                                    <div class="user-analytics-inventory-bar-container">
                                        <div class="user-analytics-inventory-bar"
                                            style="width: <?php echo $pieces_percent; ?>%;">
                                        </div>
                                    </div>

                                    <div class="user-analytics-receiving-value">
                                        <?php echo $pieces; ?>
                                    </div>
                                </div>

                                <!-- Parts -->
                                <div class="user-analytics-receiving-row">
                                    <div class="user-analytics-receiving-label">Lines</div>

                                    <div class="user-analytics-inventory-bar-container">
                                        <div class="user-analytics-inventory-bar"
                                            style="width: <?php echo $parts_percent; ?>%;">
                                        </div>
                                    </div>

                                    <div class="user-analytics-receiving-value">
                                        <?php echo $parts; ?>
                                    </div>
                                </div>


                            </div>

                            <!-- Bottom axis -->
                            <div class="user-analytics-receiving-axis">
                                <div class="user-analytics-receiving-line"></div>
                                <div class="user-analytics-receiving-axis-label">Per hour</div>
                            </div>

                        </div>
                    </div>
                </div>

                <a />

        </div>
    </div>








</body>

</html>
