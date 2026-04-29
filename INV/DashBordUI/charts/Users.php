<?php

$thisprogram = basename($_SERVER["PHP_SELF"]);
foreach ($_REQUEST as $w => $val) {
    $$w = $val;
}

if (get_cfg_var('wmsdir') !== false) {
    $wmsDir = get_cfg_var('wmsdir');
} else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

$top = str_replace("/var/www", "", $wmsDir);

$wmsServer  = isset($_SESSION['wms']['wmsServer']) ? $_SESSION['wms']['wmsServer'] : '';
$wmsHome    = isset($_SESSION['wms']['wmsHome']) ? $_SESSION['wms']['wmsHome'] : '';
$wmsAssets  = isset($_SESSION['wms']['wmsAssets']) ? $_SESSION['wms']['wmsAssets'] : '';
$wmsInclude = isset($_SESSION['wms']['wmsInclude']) ? $_SESSION['wms']['wmsInclude'] : '';
$wmsIp      = isset($wmsIp) ? $wmsIp : '';

$start_date = isset($GLOBALS['start_date']) ? $GLOBALS['start_date'] : '';
$end_date   = isset($GLOBALS['end_date']) ? $GLOBALS['end_date'] : '';

if ($wmsInclude != '') {
    @require_once "{$wmsInclude}/cl_Bluejay.php";
    @require_once "{$wmsInclude}/chk_login.php";
    @require_once "{$wmsInclude}/get_username.php";
}

$thisProgram = $_SERVER["SCRIPT_NAME"];
if (function_exists('chk_login')) chk_login($wmsHome, $thisProgram);

$username = function_exists('get_username') ? get_username() : '';

$image1 = $wmsAssets . "/images/table-sort.png";
$filterImg = $wmsAssets . "/images/filter-icon.png";

if ($wmsInclude != '') {
    @require_once "{$wmsInclude}/restSrv.php";
}

/** REST CALL **/
$rest_url_dashboard = "http://" . $wmsIp . $wmsServer . "/Dashboard_Srv.php";

$req = array(
    "action" => "employeeStatistics",
    "companyID" => isset($_SESSION['wms']['wmsDefComp']) ? $_SESSION['wms']['wmsDefComp'] : '',
    "startDate" => $start_date,
    "endDate"   => $end_date,
    "activeOnly" => true
);

$ret = function_exists('restSrv') ? restSrv($rest_url_dashboard, $req) : "";
$invBatches = json_decode($ret, true);
if (!is_array($invBatches)) $invBatches = array();

$paudTypeCount = isset($invBatches['paudTypeCount']) && is_array($invBatches['paudTypeCount'])
    ? $invBatches['paudTypeCount']
    : array();

$recordsActiveEmpTotal = isset($invBatches['recordsActiveEmpTotal'])
    ? intval($invBatches['recordsActiveEmpTotal'])
    : 0;

/* --------------------------
   MAP COUNTS EXACTLY
---------------------------*/

$recordsData = array(
    "Receiving" => 0,
    "Packing"   => 0,
    "Picking"   => 0,
    "Putaway"   => 0,
    "Other"     => 0,
    "Counting"  => 0
);

/* Receiving */
if (isset($paudTypeCount['RCV'])) $recordsData["Receiving"] = intval($paudTypeCount['RCV']);

/* Packing */
if (isset($paudTypeCount['MOV'])) $recordsData["Packing"] = intval($paudTypeCount['MOV']);

/* Picking */
if (isset($paudTypeCount['PIC'])) $recordsData["Picking"] = intval($paudTypeCount['PIC']);

/* Putaway */
if (isset($paudTypeCount['PUT'])) $recordsData["Putaway"] = intval($paudTypeCount['PUT']);

/* Other */
foreach ($paudTypeCount as $key => $count) {
    if (!in_array($key, array("RCV", "MOV", "PUT", "PIC"))) {
        $recordsData["Other"] += intval($count);
    }
}

/* --------------------------
   PERCENTAGE CALCULATION
---------------------------*/
$totalPaud = 0;
foreach ($paudTypeCount as $v) $totalPaud += intval($v);

$percentData = array(
    "Receiving" => 0,
    "Packing"   => 0,
    "Picking"   => 0,
    "Putaway"   => 0,
    "Other"     => 0,
    "Counting"  => 0
);

if ($totalPaud > 0) {
    if (isset($paudTypeCount['RCV'])) $percentData["Receiving"] = round(($paudTypeCount['RCV'] / $totalPaud) * 100, 2);
    if (isset($paudTypeCount['MOV'])) $percentData["Packing"]   = round(($paudTypeCount['MOV'] / $totalPaud) * 100, 2);
    if (isset($paudTypeCount['PIC'])) $percentData["Picking"]   = round(($paudTypeCount['PIC'] / $totalPaud) * 100, 2);
    if (isset($paudTypeCount['PUT'])) $percentData["Putaway"]   = round(($paudTypeCount['PUT'] / $totalPaud) * 100, 2);

    foreach ($paudTypeCount as $key => $val) {
        if (!in_array($key, array("RCV", "MOV", "PUT", "PIC"))) {
            $percentData["Other"] += round(($val / $totalPaud) * 100, 2);
        }
    }
}

?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Users Card</title>

    <style>
        .userchart-card {
            border-radius: 12px;
            overflow: hidden;
        }

        .userchart-header {
            background-color: #f8fafe;
            font-weight: bold;
            padding: 8px 15px;
            border-bottom: 1px solid #3B8DC4;
            background: linear-gradient(180deg, #E9F3F9 -106.38%, #9BD7FF 10106.38%);

            font-size: 1.2rem;
        }

        .userchart-body {
            padding: 15px;
        }

        .progress {
            height: 22px;
            font-size: 12px;
            font-weight: bold;
        }

        .progress-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .packing-color {
            color: #800080;
        }
    </style>

</head>

<body>

    <div class="container mt-4">

        <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/EmployeeStatistics.php?startDate=<?php echo urlencode($start_date); ?>&endDate=<?php echo urlencode($end_date); ?>"
            class="inventory-link">

            <div class="card shadow-sm userchart-card" style="border:1px solid #3B8DC4;">

                <div class="userchart-header">Users</div>

                <div class="userchart-body">

                    <p class="mb-3">
                        Total Users: <strong><?php echo $recordsActiveEmpTotal; ?></strong>

                        <span class="ms-3 text-danger">Receiving
                            <strong><?php echo $recordsData['Receiving']; ?></strong></span>
                        <span class="ms-3" style="color: #FF9900;">Putaway
                            <strong><?php echo $recordsData['Putaway']; ?></strong></span>
                        <span class="ms-3" style="color: #0d6efd;">Picking
                            <strong><?php echo $recordsData['Picking']; ?></strong></span>

                        <span class="ms-3 packing-color">Packing
                            <strong><?php echo $recordsData['Packing']; ?></strong></span>

                        <span class="ms-3 text-success">Counting
                            <strong><?php echo $recordsData['Counting']; ?></strong></span>
                        <span class="ms-3 text-secondary">Other
                            <strong><?php echo $recordsData['Other']; ?></strong></span>
                    </p>

                    <div class="progress">

                        <!-- Receiving → #dc3545 -->
                        <div class="progress-bar" title="Receiving - <?php echo $percentData['Receiving']; ?>%"
                            style="width: <?php echo $percentData['Receiving']; ?>%; background:#dc3545;">
                            <?php echo $percentData['Receiving'] > 0 ? $percentData['Receiving'] . '%' : ''; ?>
                        </div>

                        <!-- Packing → MOV → #800080 -->
                        <div class="progress-bar" title="Packing - <?php echo $percentData['Packing']; ?>%"
                            style="width: <?php echo $percentData['Packing']; ?>%; background:#800080;">
                            <?php echo $percentData['Packing'] > 0 ? $percentData['Packing'] . '%' : ''; ?>
                        </div>

                        <!-- Picking → primary -->
                        <div class="progress-bar " title="Picking - <?php echo $percentData['Picking']; ?>%"
                            style="width: <?php echo $percentData['Picking']; ?>%; background:#0d6efd;">
                            <?php echo $percentData['Picking'] > 0 ? $percentData['Picking'] . '%' : ''; ?>
                        </div>

                        <!-- Putaway → warning -->
                        <div class="progress-bar" title="Putaway - <?php echo $percentData['Putaway']; ?>%"
                            style="width: <?php echo $percentData['Putaway']; ?>%; background:#FF9900; color:black;">
                            <?php echo $percentData['Putaway'] > 0 ? $percentData['Putaway'] . '%' : ''; ?>
                        </div>


                        <!-- Other → secondary -->
                        <div class=" progress-bar bg-secondary" title="Other - <?php echo $percentData['Other']; ?>%"
                            style="width: <?php echo $percentData['Other']; ?>%;">
                            <?php echo $percentData['Other'] > 0 ? $percentData['Other'] . '%' : ''; ?>
                        </div>
                        <div class="progress-bar bg-dark" title="Counting - 0%" style="width: 0%; color:white;">
                            0%
                        </div>

                    </div>


                </div>
            </div>

        </a>

    </div>

</body>

</html>
