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
// $wmsIp = $_SERVER['HTTP_HOST'];
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";
require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";
require_once("getData.php");
// require_once __DIR__ . "/getData.php";
$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

echo "<script>console.log('Receiving.php → Start Date: " . $start_date . " | End Date: " . $end_date . "');</script>";

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1; // default to zero if not set
}
// ✅ now call function — unchanged
$x = putawayTotal($db, $company_num);

// 🔹 Extract from "toPutaway"
$putawayQty      = isset($x['toPutaway'][1]['Qty']) ? (int)$x['toPutaway'][1]['Qty'] : 0;      // e.g. 128
$putawayRecords  = isset($x['toPutaway'][1]['Records']) ? (int)$x['toPutaway'][1]['Records'] : 0; // e.g. 8

// 🔹 Calculate percentage safely
$targetValue = ($putawayRecords > 0) ? round(($putawayQty / $putawayRecords)) : 0;



?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Bar</title>
</head>

<body>
    <input type="hidden" id="wmsDefComp" value="<?php echo $_SESSION['wms']['wmsDefComp']; ?>" />

    <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2">

        <div class="card dashboard-card shadow-sm" style="max-width: 380px; width: 100%;height:288px">
            <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/PutAwayDetail.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>"
                rel="noopener noreferrer" class="inventory-link">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold" style="font-size: 1.2rem;">Putaway </span>
                    <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>

                <!-- 🔹 Actual DB values -->
                <div class="d-flex justify-content-between mb-2 px-3 mt-3">
                    <span>Total Pieces Received</span>
                    <span><b><?php echo $putawayQty; ?></b></span>
                </div>
                <div class="d-flex justify-content-between mb-2 px-3">
                    <span>Total Pieces Putaway </span>
                    <span><b><?php echo $putawayRecords; ?></b></span>
                </div>

                <div class="d-flex align-items-center justify-content-center">
                    <div id="piechart"></div>
                    <div>
                        <ul class="chart-legend list-unstyled mb-0">
                            <div class="chart-container">
                                <canvas id="gaugeChart" width="200" height="200"></canvas>
                                <div class="gauge-center-text" id="centerText"
                                    style="display: flex; align-content: center; justify-content: center; margin-top: -103px;font-weight:600">
                                    <b>0%</b>
                                </div>
                            </div>
                        </ul>
                    </div>
                </div>


            </a>
        </div>
    </div>

    <script>
    const canvas = document.getElementById('gaugeChart');
    const ctx = canvas.getContext('2d');
    const centerText = document.getElementById('centerText');

    const centerX = canvas.width / 2;
    const centerY = canvas.height / 2;
    const radius = 80;

    // 🔹 Pass PHP-calculated percentage
    const targetValue = <?php echo $targetValue; ?>;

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

        drawNeedle(value);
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
    window.addEventListener('load', () => setTimeout(animateGauge, 500));
    </script>

</body>

</html>
