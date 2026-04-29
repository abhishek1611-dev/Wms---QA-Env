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

$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/Dashboard_Srv.php";
$rest_url = "{$wmsServer}/Dashboard_Srv.php";

$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv  = "{$wmsHome}/INV/inventoryDashboard.php";

$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

echo "<script>console.log('Picking.php → Start Date: {$start_date} | End Date: {$end_date}');</script>";

// require_once("getData.php");
require_once("getTotalOrders.php");

$RcptSrv = "http://{$wmsIp}{$wmsServer}/RcptLine.php";

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1;
}

function setRData($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}

// $outgoing = totOrders($db, $company_num, $start_date, $end_date, 4, false);
$outgoing = getOrderTotals($company_num, $start_date, $end_date);
$totalOrders = isset($outgoing['totalOrders']) ? $outgoing['totalOrders'] : 0;
$toBePicked  = isset($outgoing['toBePicked'])  ? $outgoing['toBePicked']  : 0;
$toBePacked  = isset($outgoing['toBePacked'])  ? $outgoing['toBePacked']  : 0;


// $orders = isset($outgoing['ORDER']) ? $outgoing['ORDER'] : array();
// $notReleased  = setRData($orders, 'Not Released', 0);
// $awaitingPick = setRData($orders, 'Awaiting Pick', 0);
// $beingPicked  = setRData($orders, 'Being Picked', 0);
//$Packing = setRData($orders, 'Packing', 0);

// $totalOrders = setRData($orders, 'Total Orders', 0);
// $totalPicked = setRData($orders, 'PickingTotal', 0);

if ($totalOrders > 0) {
    $pickedPercent = ($toBePicked / $totalOrders) * 100;
    $pickedPercent = max(0, min(100, $pickedPercent)); // clamp 0–100
    $targetValue = round(100 - $pickedPercent);
} else {
    $targetValue = 0;
}

// 🔒 Final clamp (double safety)
$targetValue = max(0, min(100, $targetValue));



?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Picking Progress Gauge</title>

    <style>
        .picking-col-container {
            width: 100%;
        }

        .picking-card {
            max-width: 380px;
            width: 100%;
        }

        .picking-chart-container {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }

        .picking-gauge-center-text {
            margin-top: -93px;
            font-weight: 600;
            font-size: 1.2rem;
            color: #4a154b;
        }
    </style>
</head>

<body>
    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-4">
        <div class="picking-card card dashboard-card shadow-sm" style="height:288px">

            <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/PickingDetails.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>"
                class="inventory-link">

                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold" style="font-size:1.2rem;">Picking</span>
                </div>

                <div class="d-flex justify-content-between mb-2 px-3 mt-3">
                    <span>Total Orders</span>
                    <span><b id="totalOrders"></b></span>
                </div>

                <div class="d-flex justify-content-between mb-1 px-3">
                    <span>Orders to be Picked</span>
                    <span><b id="totalPicked"></b></span>
                </div>

                <div class="picking-chart-container">
                    <canvas id="pickingGaugeChart" width="200" height="200"></canvas>
                    <div class="picking-gauge-center-text" id="pickingCenterText">
                        <b>0%</b>
                    </div>
                </div>

            </a>
        </div>
    </div>

    <script>
        (function() {
            const canvas = document.getElementById('pickingGaugeChart');
            const ctx = canvas.getContext('2d');
            const centerText = document.getElementById('pickingCenterText');

            const centerX = canvas.width / 2;
            const centerY = canvas.height / 2;
            const radius = 80;

            const totalOrders = <?php echo (int)$totalOrders; ?>;
            const totalPicked = <?php echo (int)$toBePicked; ?>;
            const targetValue = <?php echo (int)$targetValue; ?>;

            document.getElementById('totalOrders').textContent = totalOrders;
            document.getElementById('totalPicked').textContent = totalPicked;

            let currentValue = 0;

            function drawGauge(value) {
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                ctx.beginPath();
                ctx.arc(centerX, centerY, radius, Math.PI, 2 * Math.PI);
                ctx.strokeStyle = '#e9ecef';
                ctx.lineWidth = 12;
                ctx.lineCap = 'round';
                ctx.stroke();

                const progressAngle = Math.PI + (value / 100) * Math.PI;

                ctx.beginPath();
                ctx.arc(centerX, centerY, radius, Math.PI, progressAngle);
                ctx.strokeStyle = '#0d6efd';
                ctx.lineWidth = 12;
                ctx.lineCap = 'round';
                ctx.stroke();
            }

            function animateGauge() {
                if (currentValue < targetValue) {
                    currentValue++;
                    centerText.textContent = currentValue + '%';
                    drawGauge(currentValue);
                    requestAnimationFrame(animateGauge);
                } else {
                    centerText.textContent = targetValue + '%';
                    drawGauge(targetValue);
                }
            }

            drawGauge(0);
            window.addEventListener('load', () => setTimeout(animateGauge, 500));
        })();
    </script>

</body>

</html>
