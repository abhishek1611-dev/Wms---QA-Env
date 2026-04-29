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

require_once("getData.php");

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

// Fetch data
$y = getAll($db, 4, $company_num, $user_id, $start_date, $end_date);

// Fixed activity order
$activities = ["Receiving", "Putaway", "Picking", "Inventory", "Replenishment"];
$recordsData = array_fill_keys($activities, 0);

// Get total
$totalRecs = isset($y['totalRecs']) ? (int)$y['totalRecs'] : 0;

// Calculate %
foreach ($y as $row) {
    if (isset($row['Activity']) && isset($row['Records']) && in_array($row['Activity'], $activities)) {
        $records = (int)$row['Records'];
        $percent = ($totalRecs > 0) ? round(($records / $totalRecs) * 100) : 0;
        $recordsData[$row['Activity']] = $percent;
    }
}

// Convert to array
$recordsArray = array_values($recordsData);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overall Activity Pie Chart</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .chart-container {
            position: relative;
            height: 300px;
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

        #pieChart {
            margin-top: -60px
        }
    </style>
</head>

<body>
    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2 dashboard-card-chart">
        <div class="card dashboard-card shadow-sm" style="max-width: 380px; width: 100%; height: 288px;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold" style="font-size: 1.2rem;">Overall Activity</span>

            </div>

            <div style="width:100%; display:flex; justify-content:center;">
                <div class="row w-100">
                    <!-- Left side - Pie Chart -->
                    <div class="col-md-6">
                        <div class="chart-container">
                            <canvas id="pieChart" ;></canvas>
                        </div>
                    </div>

                    <!-- Right side - Labels -->
                    <div class="col-md-6 d-flex align-items-center">
                        <div class="w-100">
                            <div class="legend-item" data-index="0">
                                <div class="legend-color" style="background-color:#ea4335"></div><span>Receiving</span>
                            </div>
                            <div class="legend-item" data-index="1">
                                <div class="legend-color" style="background-color:#fbbc05"></div><span>Putaway</span>
                            </div>
                            <div class="legend-item" data-index="2">
                                <div class="legend-color" style="background-color:#0d6efd"></div><span>Picking</span>
                            </div>
                            <div class="legend-item" data-index="3">
                                <div class="legend-color" style="background-color:#34a853"></div><span>Inventory</span>
                            </div>
                            <div class="legend-item" data-index="4">
                                <div class="legend-color" style="background-color:#9c27b0"></div>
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
            const dataValues = <?php echo json_encode($recordsArray); ?>;
            const labels = ['Receiving', 'Putaway', 'Picking', 'Inventory', 'Replenishment'];
            const colors = ['#ea4335', '#fbbc05', '#0d6efd', '#34a853', '#9c27b0'];

            // Hide legend items where data = 0
            document.querySelectorAll(".legend-item").forEach((item, index) => {
                if (dataValues[index] <= 0) {
                    item.classList.add("hidden");
                }
            });

            // Draw chart
            const ctx = document.getElementById('pieChart').getContext('2d');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        data: dataValues,
                        backgroundColor: colors,
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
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
                                    return `${context.label}: ${context.parsed}%`;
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
