<!-- this is static working Aug19 -->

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

$top = str_replace("/var/www", "", $wmsDir);

$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsServer = $_SESSION['wms']['wmsServer'];
$wmsIp = $_SERVER['HTTP_HOST'];
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";
require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";
require_once("getData.php");

// 🔹 Fetch actual DB data

$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

echo "<script>console.log('OverAllActivity.php → Start Date: " . $start_date . " | End Date: " . $end_date . "');</script>";
$y = getAll($db, 2, 1, 1);

// Map activities in fixed order
$activities = ["Receiving", "Putaway", "Picking", "Inventory", "Replenishment"];
$recordsData = array_fill_keys($activities, 0);

foreach ($y as $row) {
    if (isset($row['Activity']) && isset($row['Records']) && in_array($row['Activity'], $activities)) {
        $recordsData[$row['Activity']] = (int)$row['Records'];
    }
}

// Prepare data for JS
$recordsArray = array_values($recordsData);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Bar</title>
    <!-- Here boostrap.min.css mot included -->

    <style>
    .chart-container {
        position: relative;
        height: 300px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
    }

    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        margin-right: 10px;
    }
    </style>
</head>

<body>
    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2 dashboard-card-chart">
        <div class="card dashboard-card shadow-sm" style="max-width: 380px; width: 100%;height:320px">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold" style="font-size: 1.2rem;">Overall Activity</span>
                <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div style="width:100%; display:flex; justify-content:center;">
                <div class="row w-100">
                    <!-- Left side - Pie Chart -->
                    <div class="col-md-6">
                        <div class="chart-container" style="position:relative; height:220px;">
                            <canvas id="pieChart"></canvas>
                        </div>
                    </div>

                    <!-- Right side - Labels -->
                    <div class="col-md-6 d-flex align-items-center">
                        <div class="w-100">
                            <div class="legend-item d-flex align-items-center mb-2">
                                <div class="legend-color"
                                    style="background-color: #ea4335; width:16px; height:16px; border-radius:50%; margin-right:8px;">
                                </div>
                                <span>Receiving</span>
                            </div>
                            <div class="legend-item d-flex align-items-center mb-2">
                                <div class="legend-color"
                                    style="background-color: #fbbc05; width:16px; height:16px; border-radius:50%; margin-right:8px;">
                                </div>
                                <span>Putaway</span>
                            </div>
                            <div class="legend-item d-flex align-items-center mb-2">
                                <div class="legend-color"
                                    style="background-color: #4285f4; width:16px; height:16px; border-radius:50%; margin-right:8px;">
                                </div>
                                <span>Picking</span>
                            </div>
                            <div class="legend-item d-flex align-items-center mb-2">
                                <div class="legend-color"
                                    style="background-color: #34a853; width:16px; height:16px; border-radius:50%; margin-right:8px;">
                                </div>
                                <span>Inventory</span>
                            </div>
                            <div class="legend-item d-flex align-items-center mb-2">
                                <div class="legend-color"
                                    style="background-color: #9c27b0; width:16px; height:16px; border-radius:50%; margin-right:8px;">
                                </div>
                                <span>Replenishment</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const data = {
            labels: ['Receiving', 'Putaway', 'Picking', 'Inventory', 'Replenishment'],
            datasets: [{
                data: [29.2, 8.4, 45.6, 12.5, 4.3],
                backgroundColor: [
                    '#ea4335', // Red for Receiving
                    '#fbbc05', // Yellow for Putaway
                    '#4285f4', // Blue for Picking
                    '#34a853', // Green for Inventory
                    '#9c27b0' // Purple for Replenishment
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        };

        const config = {
            type: 'pie',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + '%';
                            }
                        }
                    }
                },
                onHover: (event, activeElements) => {
                    event.native.target.style.cursor = activeElements.length > 0 ? 'pointer' :
                        'default';
                }
            }
        };

        const ctx = document.getElementById('pieChart').getContext('2d');
        new Chart(ctx, config);
    });
    </script>



</body>

</html>