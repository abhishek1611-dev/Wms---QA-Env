<?php

// Initialize all request variables
foreach ($_REQUEST as $key => $value) {
    $$key = $value;
}
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

$thisprogram = basename($_SERVER["PHP_SELF"]);

if (get_cfg_var('wmsdir')) {
    $wmsDir = get_cfg_var('wmsdir');
} else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

$top = str_replace("/var/www", "", $wmsDir);

// Defining URLs and file paths
$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsServer = $_SESSION['wms']['wmsServer'];
$excel_filepath = "{$_SESSION['wms']['wmsHome']}/ImportExcelFile.xlsx";

// $wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/Dashboard_Srv.php";
$rest_url = "{$wmsServer}/Dashboard_Srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";

$groupId = $_SESSION['wms']['GroupID'];
$spriv_thru = $_SESSION['wms']['spriv_thru'];

require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";

$req = [
    'action' => 'InventoryCount',
    "companyID" => $_SESSION['wms']['wmsDefComp'],
    'startDate' => $start_date,
    'endDate' => $end_date
];

$ret = restSrv($rest_url_get_batch, $req);
$invBatches = json_decode($ret, true);
// --------- TOTAL COUNTS ----------
$totalBin      = isset($invBatches['totalBin']) ? floatval($invBatches['totalBin']) : 0;
$totalParts    = isset($invBatches['totalParts']) ? floatval($invBatches['totalParts']) : 0;
$totalPartQty  = isset($invBatches['totalPartQty']) ? floatval($invBatches['totalPartQty']) : 0;



// $req2 = array(
//     "action" => "getTotalScannedPartsAndBins",
//     "companyID" => $_SESSION['wms']['wmsDefComp'],
//     'startDate' => $start_date,
//     'endDate' => $end_date
// );
// $ret2 = restSrv($rest_url_get_batch, $req2);
// $invBinPartCount = json_decode($ret2, true);

// --------- SCANNED COUNTS ----------
$totalBinScanned       = isset($invBatches['totalBinScanned']) ? floatval($invBatches['totalBinScanned']) : 0;
$totalPartsScanned     = isset($invBatches['totalPartsScanned']) ? floatval($invBatches['totalPartsScanned']) : 0;
$totalPartsQtyScanned  = isset($invBatches['totalPartsQtyScanned']) ? floatval($invBatches['totalPartsQtyScanned']) : 0;


// --------- BIN PERCENTAGE ----------
if ($totalBin > 0 && $totalBinScanned > 0) {
    $binPercentage = ($totalBinScanned / $totalBin) * 100;
} else {
    $binPercentage = 0;
}
$binPercentage = round(max(0, min(100, $binPercentage))); // clamp 0–100

// --------- PART PERCENTAGE ----------
if ($totalParts > 0 && $totalPartsScanned > 0) {
    $partPercentage = ($totalPartsScanned / $totalParts) * 100;
} else {
    $partPercentage = 0;
}
$partPercentage = round(max(0, min(100, $partPercentage))); // clamp 0–100
$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

echo "<script>console.log('Inventory.php → Start Date: " . $start_date . " | End Date: " . $end_date . "');</script>";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Bar</title>

    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/inventory-count.css">
    <!-- <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css"> -->
    <style>
        .inventory-link {
            text-decoration: none;
            /* Removes underline */
            color: inherit;
            /* Inherits text color from parent, not blue */
        }

        .inventory-link:visited,
        .inventory-link:link,
        .inventory-link:active,
        .inventory-link:hover {
            text-decoration: none;
            /* Ensures underline never appears */
            color: inherit;
            /* Removes blue color for all states */
        }
    </style>
</head>

<body>



    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-4 dashboard-card-chart">
        <div class="card dashboard-card shadow-sm" style="max-width: 380px; width: 100%;height:288px">
            <!-- <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/InventoryDetailCount.php" target="_blank"
                rel="noopener noreferrer" class="inventory-link"> -->
            <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/InventoryDetailCount.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>"
                rel="noopener noreferrer" class="inventory-link">


                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold" style="font-size: 1.2rem;">Inventory Count</span>
                    <!-- <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                        <i class="fas fa-bars"></i>
                    </button> -->
                </div>
                <div class="d-flex justify-content-between mb-1 px-3 mt-3">
                    <span>Total Bins To Count</span>
                    <span><b id="totalBinDisplay"><?php echo $totalBin; ?></b></span>
                </div>
                <div class="d-flex justify-content-between px-3">
                    <span>Total Parts To Count</span>
                    <span><b id="totalPartsDisplay"><?php echo $totalParts; ?></b></span>
                </div>

                <div class="d-flex align-items-center justify-content-center">
                    <div id="piechart"></div>
                    <div style="width:100%">
                        <ul class="chart-legend list-unstyled mb-0">
                            <div class="progress-container fade-in">
                                <div class="progress-item">
                                    <div class="progress-label">
                                        <span>Bins</span>
                                        <span id="bins-percentage">0%</span>
                                    </div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar bins" id="bins-progress" style="width: 0%;">
                                            <div class="progress-percentage" id="bins-bar-text">0%</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="progress-item">
                                    <div class="progress-label">
                                        <span>Parts</span>
                                        <span id="parts-percentage">0%</span>
                                    </div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar parts" id="parts-progress" style="width: 0%;">
                                            <div class="progress-percentage" id="parts-bar-text">0%</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </ul>
                    </div>
                </div>
            </a>
        </div>

    </div>




    <script>
        window.addEventListener('load', function() {
            const binPercent = <?= $binPercentage ?>;
            const partPercent = <?= $partPercentage ?>;

            // Animate bins progress
            setTimeout(() => {
                const binsProgress = document.getElementById('bins-progress');
                const binsPercentage = document.getElementById('bins-percentage');
                const binsText = document.getElementById('bins-bar-text');

                binsProgress.style.width = binPercent + '%';
                binsText.textContent = binPercent + '%';
                animateCounter(binsPercentage, 0, binPercent, 2000);
            }, 500);

            // Animate parts progress
            setTimeout(() => {
                const partsProgress = document.getElementById('parts-progress');
                const partsPercentage = document.getElementById('parts-percentage');
                const partsText = document.getElementById('parts-bar-text');

                partsProgress.style.width = partPercent + '%';
                partsText.textContent = partPercent + '%';
                animateCounter(partsPercentage, 0, partPercent, 2500);
            }, 800);
        });

        function animateCounter(element, start, end, duration) {
            let startTime = null;

            function animate(currentTime) {
                if (startTime === null) startTime = currentTime;
                const timeElapsed = currentTime - startTime;
                const progress = Math.min(timeElapsed / duration, 1);
                const easeOutQuart = 1 - Math.pow(1 - progress, 4);
                const current = Math.round(start + (end - start) * easeOutQuart);

                element.textContent = current + '%';

                if (progress < 1) {
                    requestAnimationFrame(animate);
                }
            }

            requestAnimationFrame(animate);
        }
    </script>

</body>

</html>
