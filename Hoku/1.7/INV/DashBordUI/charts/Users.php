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

$wmsServer = $_SESSION['wms']['wmsServer'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";

$start_date = $GLOBALS['start_date'];
$end_date   = $GLOBALS['end_date'];

$top = str_replace("/var/www", "", $wmsDir);
$rest_url = "{$_SESSION['wms']['wmsServer']}/Dashboard_Srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsAssets = $_SESSION['wms']['wmsAssets'];

$thisProgram = $_SERVER["SCRIPT_NAME"];
require_once "{$wmsInclude}/cl_Bluejay.php";
require_once "{$wmsInclude}/chk_login.php";
require_once "{$wmsInclude}/get_username.php";

$rc = chk_login($wmsHome, $thisProgram);
$username = get_username();
$user_priv = isset($spriv_thru) ? $spriv_thru : -1;

$title = "Inventory Count Desktop";
$pg = new Bluejay;
$pg->title = $title;
if ($username != "") {
    $pg->User["Name"] = $username;
}
$wmsAssets = $_SESSION['wms']['wmsAssets'];
$image1 = "$wmsAssets/images/table-sort.png";
$filterImg = "$wmsAssets/images/filter-icon.png";
require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";

$rest_url_dashboard = "http://{$wmsIp}{$wmsServer}/Dashboard_Srv.php";

$req = [
    "action" => "employeeStatistics",
    "companyID" => $_SESSION['wms']['wmsDefComp'],
    'startDate' => $start_date,
    'endDate' => $end_date
];

$ret = restSrv($rest_url_dashboard, $req);
$invBatches = json_decode($ret, true);

$paudTypeCount = isset($invBatches['paudTypeCount']) ? $invBatches['paudTypeCount'] : [];

$recordsActiveEmpTotal = isset($invBatches['recordsActiveEmpTotal'])
    ? intval($invBatches['recordsActiveEmpTotal'])
    : 0;

/* --------------------------
   MAP COUNTS TO LABELS
---------------------------*/
$recordsData = [
    "Receiving" => 0,
    "Putaway"   => 0,
    "Packing"   => 0,
    "Counting"  => 0,
    "Other"     => 0
];

// Known types
if (isset($paudTypeCount['RCV'])) {
    $recordsData["Receiving"] = $paudTypeCount['RCV'];
}
if (isset($paudTypeCount['MOV'])) {
    $recordsData["Putaway"]  = $paudTypeCount['MOV'];
}
if (isset($paudTypeCount['PIC'])) {
    $recordsData["Packing"]  = $paudTypeCount['PIC'];
}

// Add all unknown types to Other
foreach ($paudTypeCount as $key => $count) {
    if (!in_array($key, ["RCV", "MOV", "PIC"])) {
        $recordsData["Other"] += $count;
    }
}

/* --------------------------
   PERCENTAGE CALCULATION
---------------------------*/
$totalPaud = array_sum($paudTypeCount);

$percentData = [];
foreach ($paudTypeCount as $key => $value) {
    $percentData[$key] = ($totalPaud > 0) ? round(($value / $totalPaud) * 100, 2) : 0;
}

/* -------------------------
   MAP PERCENT TO UI LABELS
--------------------------*/
$percentDataMapped = [
    "Receiving" => isset($percentData['RCV']) ? $percentData['RCV'] : 0,
    "Putaway"   => isset($percentData['MOV']) ? $percentData['MOV'] : 0,
    "Packing"   => isset($percentData['PIC']) ? $percentData['PIC'] : 0,
    "Counting"  => 0,
    "Other"     => 0
];

// Add percentages of unknown types to "Other"
foreach ($percentData as $key => $pct) {
    if (!in_array($key, ["RCV", "MOV", "PIC"])) {
        $percentDataMapped["Other"] += $pct;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Card</title>

    <style>
        .userchart-card {
            border-radius: 12px;
            overflow: hidden;
        }

        .userchart-header {
            background-color: #eaf4fb;
            font-weight: bold;
            padding: 8px 15px;
            border-bottom: 1px solid #ddd;
        }

        .userchart-body {
            padding: 15px;
        }

        .userchart-progress {
            height: 25px;
            border-radius: 0.5rem;
            overflow: hidden;
        }

        .userchart-progress-bar {
            font-size: 14px;
        }

        .userchart-count-text {
            font-weight: bold;
            margin-left: 3px;
        }
    </style>
</head>

<body>

    <div class="container mt-4">
        <a href="<?php echo $wmsHome; ?>/INV/DashBordUI/DetailPages/EmployeeStatistics.php?startDate=<?= urlencode($start_date) ?>&endDate=<?= urlencode($end_date) ?>"
            rel="noopener noreferrer" class="inventory-link">

            <div class="card shadow-sm userchart-card" style="border: 1px solid #80808085;">

                <!-- Header -->
                <div class="userchart-header">Users</div>

                <!-- Body -->
                <div class="userchart-body">
                    <p class="mb-3">
                        Total Users <span class="fw-bold"><?php echo $recordsActiveEmpTotal; ?></span>

                        <span class="ms-3 text-danger">Receiving
                            <span class="userchart-count-text"><?= $recordsData['Receiving'] ?></span>
                        </span>

                        <span class="ms-3 text-warning">Putaway
                            <span class="userchart-count-text"><?= $recordsData['Putaway'] ?></span>
                        </span>

                        <span class="ms-3 text-primary">Packing
                            <span class="userchart-count-text"><?= $recordsData['Packing'] ?></span>
                        </span>

                        <span class="ms-3 text-success">Counting
                            <span class="userchart-count-text">0</span>
                        </span>
                        <span class="ms-3 text-success">Other
                            <span class="userchart-count-text"><?= $recordsData['Other'] ?></span>
                        </span>

                    </p>

                    <!-- Progress bar -->
                    <div class="progress" style="height: 18px;">

                        <!-- Receiving -->
                        <div class="progress-bar bg-success" role="progressbar"
                            style="width: <?= $percentDataMapped['Receiving'] ?>%;"
                            title="Receiving: <?= $percentDataMapped['Receiving'] ?>%">
                        </div>

                        <!-- Putaway -->
                        <div class="progress-bar bg-primary" role="progressbar"
                            style="width: <?= $percentDataMapped['Putaway'] ?>%;"
                            title="Putaway: <?= $percentDataMapped['Putaway'] ?>%">
                        </div>

                        <!-- Packing -->
                        <div class="progress-bar bg-warning" role="progressbar"
                            style="width: <?= $percentDataMapped['Packing'] ?>%;"
                            title="Packing: <?= $percentDataMapped['Packing'] ?>%">
                        </div>

                        <!-- Other -->
                        <div class="progress-bar bg-secondary" role="progressbar"
                            style="width: <?= $percentDataMapped['Other'] ?>%;"
                            title="Other: <?= $percentDataMapped['Other'] ?>%">
                        </div>

                    </div>

                </div>
            </div>

        </a>
    </div>

</body>

</html>