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
$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

echo "<script>console.log('Packing.php → Start Date: " . $start_date . " | End Date: " . $end_date . "');</script>";

// require_once("getData.php");
// require_once __DIR__ . "/getData.php";
require_once("getTotalOrders.php");

$RcptSrv = "http://{$wmsIp}{$wmsServer}/RcptLine.php";

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1;
}

$isPackingTrue = true;
// $outgoing = totOrders($db, $company_num, 0, $isPackingTrue);
// $outgoing = totOrders($db, $company_num, $start_date, $end_date, 4, true);
$outgoing = getOrderTotals($company_num, $start_date, $end_date);

$totalOrders = isset($outgoing['totalOrders']) ? $outgoing['totalOrders'] : 0;
$toBePicked  = isset($outgoing['toBePicked'])  ? $outgoing['toBePicked']  : 0;
$toBePacked  = isset($outgoing['toBePacked'])  ? $outgoing['toBePacked']  : 0;

// $orders = isset($outgoing['ORDER']) ? $outgoing['ORDER'] : array();
// $zeropicked  = setRData($orders, 'Zero Picked', 0);
// $notReleased  = setRData($orders, 'Not Released', 0);
// $awaitingPick = setRData($orders, 'Awaiting Pick', 0);
// $beingPicked  = setRData($orders, 'Being Picked', 0);
// $beingPacked = setRData($orders, 'Packing', 0);
// $totalPacked = setRData($orders, 'PackingTotalNew', 0);

// $totalOrders = $notReleased + $awaitingPick + $beingPicked + $beingPacked;
// $totalOrders  = setRData($orders, 'Total Orders', 0);

// $totalPacked = $beingPacked + $zeropicked;

if ($totalOrders > 0) {
    $pickedPercent = ($toBePicked / $totalOrders) * 100;
    $pickedPercent = max(0, min(100, $pickedPercent)); // clamp 0–100
    $targetValue = round(100 - $pickedPercent);
} else {
    $targetValue = 0;
}

// 🔒 Ensure targetValue also stays within 0–100
$targetValue = max(0, min(100, $targetValue));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packing Progress Bar</title>
    <style>
        /* PACKING-SPECIFIC CSS */
        .packing-progress-container {
            width: 100%;
            max-width: 300px;
            margin-top: 32px;
            margin-left: auto;
            margin-right: auto;
        }

        .packing-progress-bar-wrapper {
            background-color: #e9ecef;
            height: 30px;
            overflow: hidden;
            position: relative;
            margin-bottom: 15px;
        }

        .packing-progress-bar {
            background-color: #800080;
            /* blue for packing */
            height: 100%;
            width: 0%;
            transition: width 2s ease-in-out;
            position: relative;
        }

        .packing-progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-weight: bold;
            font-size: 14px;
            z-index: 10;
        }

        .packing-progress-label {
            text-align: center;
            margin-top: 10px;
            font-size: 14px;
            color: #6c757d;
        }
    </style>
</head>

<body>
    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-4 dashboard-card-chart">
        <div class="card dashboard-card shadow-sm" style="max-width: 380px; width: 100%;height:288px">
            <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/PackingDetails.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>"
                rel="noopener noreferrer" class="inventory-link">

                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold" style="font-size: 1.2rem;">Packing</span>
                    <!-- <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                        <i class="fas fa-bars"></i>
                    </button> -->
                </div>

                <div class="d-flex justify-content-between mb-1 px-3 mt-3">
                    <span>Total Orders</span>
                    <span><b><?php echo $totalOrders; ?></b></span>
                </div>

                <div class="d-flex justify-content-between px-3">
                    <span>Orders to be Packed</span>
                    <span><b><?php echo $toBePacked; ?></b></span>
                </div>

                <div style="width:100%; display:flex; justify-content:center;">
                    <div class="packing-progress-container fade-in">
                        <div class="packing-progress-bar-wrapper">
                            <div class="packing-progress-bar" id="packingProgressBar">
                                <div class="packing-progress-text" id="packingProgressText">0%</div>
                            </div>
                        </div>
                    </div>
                </div>


            </a>

        </div>
    </div>

    <script>
        // Packing progress bar script
        window.addEventListener('load', function() {
            const progressBar = document.getElementById('packingProgressBar');
            const progressText = document.getElementById('packingProgressText');

            const targetValue = <?php echo $targetValue; ?>;

            console.log("Packing → targetValue", targetValue);

            setTimeout(function() {
                progressBar.style.width = targetValue + '%';

                let current = 0;
                const increment = targetValue / 30;

                const animation = setInterval(function() {
                    current += increment;
                    if (current >= targetValue) {
                        current = targetValue;
                        clearInterval(animation);
                    }
                    progressText.textContent = Math.round(current) + '%';
                }, 33);
            }, 100);
        });
    </script>
</body>

</html>
