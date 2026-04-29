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

$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

echo "<script>console.log('Picking.php → Start Date: " . $start_date . " | End Date: " . $end_date . "');</script>";
require_once("getData.php");
// require_once __DIR__ . "/getData.php";

$RcptSrv = "http://{$wmsIp}{$wmsServer}/RcptLine.php";

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1; // default to zero if not set
}

function setRData($var, $fld, $def = "")
{
    return isset($var[$fld]) ? $var[$fld] : $def;
}
// $outgoing = totOrders($db, $company_num, 4, false, $start_date, $end_date);
$outgoing = totOrders($db, $company_num, $start_date, $end_date, 4, false);

$orders = isset($outgoing['ORDER']) ? $outgoing['ORDER'] : array();

$notReleased  = setRData($orders, 'Not Released', 0);
$awaitingPick = setRData($orders, 'Awaiting Pick', 0);
$beingPicked  = setRData($orders, 'Being Picked', 0);
$Packing = isset($Packing) ? $Packing : setRData($orders, 'Packing', 0);
$Packing = setRData($orders, 'Packing', 0);
// $totalOrders = $notReleased + $awaitingPick + $beingPicked + $Packing;
$totalOrders  = setRData($orders, 'Total Orders', 0);
// $totalPicked = $beingPicked + $awaitingPick;
$totalPicked = setRData($orders, 'PickingTotal', 0);


$targetValue = $totalOrders > 0 ? round(($totalPicked / $totalOrders) * 100) : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Picking Progress Gauge</title>

    <style>
    /* Picking-specific CSS */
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
        display: flex;
        align-content: center;
        justify-content: center;
        margin-top: -93px;
        font-weight: 600;
        font-size: 1.2rem;
        color: #4a154b;
    }
    </style>
</head>

<body>

    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-4">
        <div class="picking-card card dashboard-card shadow-sm" style="max-width: 380px; width: 100%;height:288px">

            <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/PickingDetails.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>"
                rel="noopener noreferrer" class="inventory-link">

                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold" style="font-size: 1.2rem;">Picking</span>
                    <!-- <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                        <i class="fas fa-bars"></i>
                    </button> -->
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
                    <div class="picking-gauge-center-text" id="pickingCenterText"><b>0%</b></div>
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

        // ✅ Inject PHP values into JS
        const totalOrders = <?php echo (int)$totalOrders; ?>;
        const totalPicked = <?php echo (int)$totalPicked; ?>;
        const targetValue = <?php echo (int)$targetValue; ?>;

        // ✅ Update DOM with values
        document.getElementById('totalOrders').textContent = totalOrders;
        document.getElementById('totalPicked').textContent = totalPicked;

        let currentValue = 0;
        let animationId;

        function drawGauge(value) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            // Background arc
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, Math.PI, 2 * Math.PI);
            ctx.strokeStyle = '#e9ecef';
            ctx.lineWidth = 12;
            ctx.lineCap = 'round';
            ctx.stroke();

            // Progress arc
            const progressAngle = Math.PI + (value / 100) * Math.PI;
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, Math.PI, progressAngle);
            ctx.strokeStyle = '#ff9500';
            ctx.lineWidth = 12;
            ctx.lineCap = 'round';
            ctx.stroke();

            drawTickMarks();
            drawNeedle(value);
        }

        function drawTickMarks() {
            const tickCount = 11; // 0–100 in steps of 10
            ctx.strokeStyle = '#ddd';
            ctx.lineWidth = 2;

            for (let i = 0; i < tickCount; i++) {
                const angle = Math.PI + (i / (tickCount - 1)) * Math.PI;
                const startRadius = radius - 15;
                const endRadius = radius - 5;

                const startX = centerX + Math.cos(angle) * startRadius;
                const startY = centerY + Math.sin(angle) * startRadius;
                const endX = centerX + Math.cos(angle) * endRadius;
                const endY = centerY + Math.sin(angle) * endRadius;

                ctx.beginPath();
                ctx.moveTo(startX, startY);
                ctx.lineTo(endX, endY);
                ctx.stroke();
            }

            ctx.strokeStyle = '#eee';
            ctx.lineWidth = 1;

            for (let i = 0; i < 21; i++) {
                if (i % 2 !== 0) {
                    const angle = Math.PI + (i / 20) * Math.PI;
                    const startRadius = radius - 10;
                    const endRadius = radius - 5;

                    const startX = centerX + Math.cos(angle) * startRadius;
                    const startY = centerY + Math.sin(angle) * startRadius;
                    const endX = centerX + Math.cos(angle) * endRadius;
                    const endY = centerY + Math.sin(angle) * endRadius;

                    ctx.beginPath();
                    ctx.moveTo(startX, startY);
                    ctx.lineTo(endX, endY);
                    ctx.stroke();
                }
            }
        }

        function drawNeedle(value) {
            const needleAngle = Math.PI + (value / 100) * Math.PI;
            const needleLength = radius - 20;

            ctx.save();
            ctx.translate(centerX, centerY);
            ctx.rotate(needleAngle);

            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.lineTo(needleLength, 0);
            ctx.strokeStyle = '#4a154b';
            ctx.lineWidth = 3;
            ctx.lineCap = 'round';
            ctx.stroke();

            ctx.restore();

            ctx.beginPath();
            ctx.arc(centerX, centerY, 6, 0, 2 * Math.PI);
            ctx.fillStyle = '#4a154b';
            ctx.fill();

            ctx.beginPath();
            ctx.arc(centerX, centerY, 6, 0, 2 * Math.PI);
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 2;
            ctx.stroke();
        }

        function animateGauge() {
            if (currentValue < targetValue) {
                currentValue += 1;
                centerText.textContent = Math.round(currentValue) + '%';
                drawGauge(currentValue);
                animationId = requestAnimationFrame(animateGauge);
            } else {
                centerText.textContent = targetValue + '%';
                drawGauge(targetValue);
            }
        }

        drawGauge(0);

        window.addEventListener('load', function() {
            setTimeout(animateGauge, 500);
        });
    })();
    </script>


</body>

</html>