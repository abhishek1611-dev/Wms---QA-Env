<?php
// inv_dashboard.php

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

// $wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/UserDashboard_Srv.php";
$rest_url = "{$wmsServer}/UserDashboard_Srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";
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
// echo "<script>console.log(' Selected Users Trends: " . implode(',', $selectedUsers) . "');</script>";
// echo "<script>console.log('OverallProductivityTrends.php → Start Date: {$start_date} | End Date: {$end_date}');</script>";



require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";
 
$req = [
    "action" => "OverallTrendsLine", 
    "selectedUsers" => $selectedUsers,
    "startDate" => $start_date,
    "endDate" => $end_date,
    "view_type" => $view_type,
    "exclude_weekends" => $exclude_weekends,
    "weekdays" => $weekdays
];

$ret = restSrv($rest_url_get_batch, $req);
$invBatches = json_decode($ret, true);


// Collect all unique periods and build period->type->value map from API data
$dateMap = [];

if (!empty($invBatches['overallTrendsData']) && is_array($invBatches['overallTrendsData'])) {

    foreach ($invBatches['overallTrendsData'] as $row) {
$period = isset($row['period_label']) ? trim($row['period_label']) : '';
$fullLabel = isset($row['period_full_label']) ? $row['period_full_label'] : $period;
       $type   = isset($row['activity_type']) ? strtoupper(trim($row['activity_type'])) : '';
        $value  = isset($row['total_parts_scanned']) ? (int)$row['total_parts_scanned'] : 0;
if (!isset($chartFullLabels[$period])) {
    $chartFullLabels[$period] = $fullLabel;
}
        if ($period === '' || $type === '') continue;

        // initialize period if not exists
        if (!isset($dateMap[$period])) {

            $dateMap[$period] = [
                "PIC" => 0,
                "REC" => 0,
                "PUT" => 0,
                "INV" => 0,
                "full_label" => $fullLabel
            ];
        }

        // assign value
        if (isset($dateMap[$period][$type])) {
            $dateMap[$period][$type] = $value;
        }
    }
} 

// Sort periods in correct order
// ksort($dateMap);

// Build chart arrays
$chartLabels   = []; 
$pickingData   = [];
$receivingData = [];
$putawayData   = [];
$inventoryData = [];
$chartFullLabels = [];

foreach ($dateMap as $period => $values) {

    $chartLabels[]   = $period;
$chartFullLabels[] = $values['full_label'];
    $pickingData[]   = $values['PIC'];
    $receivingData[] = $values['REC'];
    $putawayData[]   = $values['PUT'];
    $inventoryData[] = $values['INV'];
}

// Dynamic Y-axis based on actual data
$allValues = array_merge($pickingData, $receivingData, $putawayData, $inventoryData);
$maxVal = !empty($allValues) ? max($allValues) : 10;

// Smart Y-axis max calculation
if ($maxVal <= 10) {
    $yMax  = ceil($maxVal / 2) * 2 + 2;  // e.g. 5 → 8
    $yStep = 2;
} elseif ($maxVal <= 50) {
    $yMax  = ceil($maxVal / 10) * 10 + 10; // e.g. 35 → 50
    $yStep = 10;
} elseif ($maxVal <= 200) {
    $yMax  = ceil($maxVal / 25) * 25 + 25;
    $yStep = 25;
} elseif ($maxVal <= 500) {
    $yMax  = ceil($maxVal / 50) * 50 + 50;
    $yStep = 50;
} else {
    $yMax  = ceil($maxVal / 100) * 100 + 100;
    $yStep = 100;
}

$yMin = 0;





?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Overall Productivity Trends</title>
    <script src="<?php echo $wmsHome; ?>/assets/js/chart.umd.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script> -->
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_user_trends.css">
</head>

<body>

    <div class="col-md-12">
        <div class="overallproductivity_main">
            <div class="user-analytics-card">
                <!-- Header -->
                <div class="user-analytics-card-header">
                    <div class="user-analytics-card-header-left">
                        <svg class="user-analytics-chart-icon" viewBox="0 0 48 48" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <rect x="4" y="28" width="8" height="16" rx="2" fill="#4285F4" />
                            <rect x="16" y="18" width="8" height="26" rx="2" fill="#EA4335" />
                            <rect x="28" y="8" width="8" height="36" rx="2" fill="#FBBC05" />
                            <rect x="40" y="4" width="4" height="2" rx="1" fill="#34A853" />
                            <path d="M8 24L18 14L28 20L40 6" stroke="#34A853" stroke-width="3" stroke-linecap="round"
                                stroke-linejoin="round" />
                            <path d="M34 6H40V12" stroke="#34A853" stroke-width="3" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        <span class="user-analytics-card-title">User Overall Productivity Trends</span>
                    </div>
                    <div class="user-analytics-header-actions">
                        <button class="user-analytics-refresh-btn" id="refreshBtn" title="Refresh">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>

                <!-- Chart Area -->
                <div class="user-analytics-chart-wrapper">
                    <div class="user-analytics-spinner-overlay" id="spinnerOverlay">
                        <div class="user-analytics-spinner"></div>
                        <span class="user-analytics-spinner-text">Loading data...</span>
                    </div>
                    <canvas id="productivityChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <script>
    const labels = <?php echo json_encode($chartLabels); ?>;
    const fullLabels = <?php echo json_encode($chartFullLabels); ?>;

    const datasets = [{
            label: 'Picking',
            data: <?php echo json_encode($pickingData); ?>,
            borderColor: '#4285F4',
            backgroundColor: '#4285F4',
            pointBackgroundColor: '#4285F4',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7,
            borderWidth: 2.5,
            tension: 0.3
        },
        {
            label: 'Receiving',
            data: <?php echo json_encode($receivingData); ?>,
            borderColor: '#EA4335',
            backgroundColor: '#EA4335',
            pointBackgroundColor: '#EA4335',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7,
            borderWidth: 2.5,
            tension: 0.3
        },
        {
            label: 'Putaway',
            data: <?php echo json_encode($putawayData); ?>,
            borderColor: '#FBBC05',
            backgroundColor: '#FBBC05',
            pointBackgroundColor: '#FBBC05',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7,
            borderWidth: 2.5,
            tension: 0.3
        },
        {
            label: 'Inventory',
            data: <?php echo json_encode($inventoryData); ?>,
            borderColor: '#34A853',
            backgroundColor: '#34A853',
            pointBackgroundColor: '#34A853',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7,
            borderWidth: 2.5,
            tension: 0.3
        }
    ];

    const yMin = <?php echo $yMin; ?>;
    const yMax = <?php echo $yMax; ?>;
    const yStep = <?php echo $yStep; ?>;

    let chart;

    function buildChart() {
        const ctx = document.getElementById('productivityChart').getContext('2d');
        if (chart) chart.destroy();
        chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels,
                datasets: JSON.parse(JSON.stringify(datasets))
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                aspectRatio: 2.2,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 24,
                            font: {
                                size: 13,
                                weight: '500'
                            },
                            color: '#495057'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            title: function(context) {
                                const index = context[0].dataIndex;
                                return fullLabels[index]; // 👈 SHOW FULL LABEL HERE
                            }
                        },
                        backgroundColor: '#1a1a2e',
                        titleFont: {
                            size: 13
                        },
                        bodyFont: {
                            size: 12
                        },
                        padding: 12,
                        cornerRadius: 8,
                        boxPadding: 4,
                        usePointStyle: true
                    }
                },
                scales: {
                    y: {
                        min: yMin,
                        max: yMax,
                        ticks: {
                            stepSize: yStep,
                            font: {
                                size: 12
                            },
                            color: '#000',
                            padding: 8
                        },
                        title: {
                            display: true,
                            text: 'Lines Per Hour',
                            font: {
                                size: 13,
                                weight: '600'
                            },
                            color: '#495057',
                            padding: 8
                        },
                        grid: {
                            color: '#f1f3f5',
                            drawBorder: false
                        },
                        border: {
                            display: false
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 12
                            },
                            color: '#000',
                            padding: 8,
                            minRotation: 45,
                            maxRotation: 45
                        },
                        grid: {
                            display: false
                        },
                        border: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    buildChart();

    document.getElementById('refreshBtn').addEventListener('click', function() {
        const btn = this;
        const overlay = document.getElementById('spinnerOverlay');
        btn.classList.add('spinning');
        overlay.classList.add('active');
        setTimeout(() => {
            window.location.reload();
        }, 1000);
    });
    </script>
</body>

</html>
