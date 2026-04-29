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
// require_once $wmsDir . "/INV/DashBordUI/getData.php";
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


// $wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/UserDashboard_Srv.php";
$rest_url = "{$wmsServer}/UserDashboard_Srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];
$selectedUsers = $GLOBALS['selectedUsers'];
$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];
$today = date('Y-m-d');
$ReceivingImg = $wmsHome . "/assets/images/user-analytics-dashboard/1.jpeg";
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
//     $start_date = date('Y-m-d', strtotime('-30 days', strtotime($today)));
// }

// echo "<script>console.log(' Selected Users Trends: " . implode(',', $selectedUsers) . "');</script>";
// echo "<script>console.log('OverallProductivityTrends.php → Start Date: {$start_date} | End Date: {$end_date}');</script>";


 
require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";

$req = [
    "action" => "OverallProductivity",
    "selectedUsers" => $selectedUsers,
    "startDate" => $start_date,
    "endDate" => $end_date,
     "view_type" => $view_type,
    "exclude_weekends" => $exclude_weekends,
    "weekdays" => $weekdays
];

$ret = restSrv($rest_url_get_batch, $req);
$overallProductivityData = json_decode($ret, true);

$activityMap = [
    'REC' => 'Receiving',
    'RCV' => 'Receiving',
    'PUT' => 'Putaway',
    'MOV' => 'Putaway',
    'PIC' => 'Picking',
    'INV' => 'Inventory'
];

$chartLabels = [];
$chartData = [];
$chartColors = [];

$colorMap = [
    'Receiving' => '#ea4335',
    'Putaway'   => '#fbbc05',
    'Picking'   => '#0d6efd',
    'Inventory' => '#34a853'
];

if (!empty($overallProductivityData['overallProductivity'])) {

    foreach ($overallProductivityData['overallProductivity'] as $row) {

        $code = strtoupper($row['activity_type']);
        $percentage = (int)$row['percentage'];

        if (isset($activityMap[$code])) {

            $label = $activityMap[$code];

            // merge same label if multiple codes
            if (!isset($chartData[$label])) {
                $chartData[$label] = 0;
            }

            $chartData[$label] += $percentage;
        }
    }

    foreach ($chartData as $label => $value) {
        $chartLabels[] = $label;
        $chartDataFinal[] = $value;
        $chartColors[] = $colorMap[$label];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overall Productivity</title>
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

    .chart-container {
        position: relative;
        width: 100%;
        max-width: 180px;
        /* controls chart width */
        height: 180px;
        /* controls chart height */
        margin: 0 auto;
        /* center horizontally */
    }

    .legend-item {
        display: flex;
        align-items: center;
        margin-bottom: 8px;
    }

    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        margin-right: 10px;
    }

    .legend-item.hidden {
        display: none !important;
    }

    @media (max-width: 768px) {
        .chart-container {
            max-width: 140px;
            height: 140px;
        }
    }
    </style>
</head>

<body>



    <div class=" d-flex justify-content-center mt-2 dashboard-card-chart">
        <div class="card dashboard-card shadow-sm" style="width: 100%; height: 527px;">
            <div class="card-header d-flex align-items-center">

                <img src="<?= $ReceivingImg ?>" alt="Inventory Logo"
                    style="width:40px; height:40px; margin-right:15px;">

                <span class="fw-bold" style="font-size: 1.2rem;">
                    Overall Activity
                </span>

            </div>



            <form method="POST" action="<?= $wmsHome ?>/INV/UserDashboardAnalytics/UserDashboardDetails/OverallActivityUserAnalyticsDetails.php?
startDate=<?= urlencode($start_date) ?>
&endDate=<?= urlencode($end_date) ?>
&view_type=<?= urlencode($view_type) ?>
&exclude_weekends=<?= urlencode($exclude_weekends) ?>
&weekdays=<?= urlencode($weekdays) ?>" style="text-decoration: none; cursor: pointer;" onclick="this.submit()">

                <input type="hidden" name="selectedUsers" value="<?= htmlspecialchars(implode(',', $selectedUsers)) ?>">


                <div style="width:100%; display:flex; justify-content:center;">
                    <div class="row w-100">

                        <!-- Left side - Pie Chart -->
                        <div class="col-md-6">
                            <div class="chart-container">
                                <canvas id="pieChart"></canvas>
                            </div>
                        </div>

                        <!-- Right side - Labels -->
                        <div class="col-md-6 d-flex justify-content-center align-items-center">
                            <div class="w-100">

                                <?php foreach ($chartData as $label => $value): ?>
                                <div class="legend-item">
                                    <div class="legend-color" style="background-color:<?= $colorMap[$label] ?>"></div>
                                    <span>
                                        <?= $label ?>
                                        <b class="float-end mx-2"><?= $value ?>%</b>
                                    </span>
                                </div>
                                <?php endforeach; ?>

                            </div>
                        </div>

                    </div>
                </div>

                <!-- ✅ ADD THIS STATS SECTION -->
                <div class="px-3 pb-2 mt-5" style="font-size:15px;">

                    <div class="d-flex justify-content-between mb-1">
                        <span>Tasks Completed</span>
                        <span class="fw-bold"><?php echo isset($overallProductivityData['taskMetrics']['tasks_completed']) 
        ? intval($overallProductivityData['taskMetrics']['tasks_completed']) 
        : 0; ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-1">
                        <span>Avg. Task Time</span>
                        <span class="fw-bold"><?php echo isset($overallProductivityData['taskMetrics']['avg_task_time']) 
        ? intval($overallProductivityData['taskMetrics']['avg_task_time']) 
        : 0; ?> min</span>
                    </div>

                    <div class="d-flex justify-content-between mb-1">
                        <span>Active Employees</span>
                        <span class="fw-bold"> <?php echo isset($overallProductivityData['taskMetrics']['active_employees']) 
        ? intval($overallProductivityData['taskMetrics']['active_employees']) 
        : 0; ?></span>
                    </div>


                </div>
                <!-- END STATS SECTION -->
            </form>
        </div>
    </div>









    <script>
    document.addEventListener("DOMContentLoaded", function() {

        const labels = <?= json_encode($chartLabels) ?>;
        const dataValues = <?= json_encode(array_values($chartData)) ?>;
        const colors = <?= json_encode($chartColors) ?>;

        const ctx = document.getElementById('pieChart').getContext('2d');

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: dataValues,
                    backgroundColor: colors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ": " + context.parsed + "%";
                            }
                        }
                    }
                }
            }
        });

    });
    </script>
</body>

</html>
