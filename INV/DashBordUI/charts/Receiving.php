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
$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsServer = $_SESSION['wms']['wmsServer'];

$wmsHome = $_SESSION['wms']['wmsHome'];
// $wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";
$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

echo "<script>console.log('Receiving.php → Start Date: " . $start_date . " | End Date: " . $end_date . "');</script>";

// ✅ now call function — unchanged
require_once("getData.php");
// require_once __DIR__ . "/getData.php";

// require_once __DIR__ . "/getData.php"; 
// $wmsIp = $_SERVER['HTTP_HOST'];

$RcptSrv = "http://{$wmsIp}{$wmsServer}/RcptLine.php";

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1; // default to zero if not set 
}
$x = getPOProcess($db, $company_num);
// print_r($x);

// Safeguard against division by zero
$onDock = isset($x['onDock']) ? (int)$x['onDock'] : 0;
$inProcess = isset($x['inProcess']) ? (int)$x['inProcess'] : 0;

$targetPercentage = ($onDock > 0 && $inProcess > 0)
    ? round(($inProcess / $onDock) * 100)
    : 0;

$targetPercentage = max(0, min(100, $targetPercentage));

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receiving Progress Bar</title>

    <style>
        /* RECEIVING-SPECIFIC CSS */
        .receiving-progress-container {
            width: 100%;
            max-width: 300px;
            margin-top: 50px;

            /* New for center alignment */
            margin-left: auto;
            margin-right: auto;
        }


        .receiving-progress-bar-wrapper {
            background-color: #e9ecef;
            height: 30px;
            overflow: hidden;
            position: relative;
            margin-bottom: 15px;
        }

        .receiving-progress-bar {
            background-color: #dc3545;
            /* red color for receiving */
            height: 100%;
            width: 0%;
            transition: width 2s ease-in-out;
            position: relative;
        }

        .receiving-progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-weight: bold;
            font-size: 14px;
            z-index: 10;
        }

        .receiving-progress-label {
            text-align: center;
            margin-top: 10px;
            font-size: 14px;
            color: #6c757d;
        }
    </style>
</head>

<body>
    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2 dashboard-card-chart">
        <div class="card dashboard-card shadow-sm" style="width: 100%;height:288px">
            <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/ReceivingDetail.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>"
                rel="noopener noreferrer" class="inventory-link">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold" style="font-size: 1.2rem;">Receiving</span>
                    <!-- <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                        <i class="fas fa-bars"></i>
                    </button> -->
                </div>
                <div class="d-flex justify-content-between mb-1 px-3 mt-3">
                    <span>Total Orders On Dock</span>
                    <span><b id="receivingTotalBinDisplay"><?php echo $onDock; ?></b></span>
                </div>
                <div class="d-flex justify-content-between px-3">
                    <span>Orders in Process</span>
                    <span><b id="receivingTotalPartsDisplay"><?php echo $inProcess; ?></b></span>
                </div>
                <div style="width:100%; display:flex; justify-content:center;">
                    <div class="receiving-progress-container fade-in">
                        <div class="receiving-progress-bar-wrapper">
                            <div class="receiving-progress-bar" id="receivingProgressBar">
                                <div class="receiving-progress-text" id="receivingProgressText">0%</div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>

        </div>
    </div>

    <script>
        // Receiving progress bar script
        window.addEventListener('load', function() {
            const progressBar = document.getElementById('receivingProgressBar');
            const progressText = document.getElementById('receivingProgressText');

            const targetPercentage = <?php echo $targetPercentage; ?>;

            console.log("targetPercentage", targetPercentage)
            setTimeout(function() {
                progressBar.style.width = targetPercentage + '%';

                let current = 0;
                const increment = targetPercentage / 30;

                const animation = setInterval(function() {
                    current += increment;
                    if (current >= targetPercentage) {
                        current = targetPercentage;
                        clearInterval(animation);
                    }
                    progressText.textContent = Math.round(current) + '%';
                }, 33);
            }, 100);
        });
    </script>

</body>

</html>
