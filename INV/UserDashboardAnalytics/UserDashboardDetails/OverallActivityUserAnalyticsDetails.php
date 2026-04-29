<?php
session_start();
require($_SESSION["wms"]["wmsConfig"]);
require_once("{$_SESSION['wms']['wmsInclude']}/chklogin.php");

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
function setRData($var, $fld, $def = "") {
    return (is_array($var) && isset($var[$fld])) ? $var[$fld] : $def;
}
$start_date       = isset($_GET['startDate']) ? $_GET['startDate'] : '';
$end_date         = isset($_GET['endDate'])   ? $_GET['endDate']   : '';
$view_type        = setRData($_GET, 'view_type', 'daily');
$exclude_weekends = setRData($_GET, 'exclude_weekends', 0);
$weekdays         = setRData($_GET, 'weekdays', '2,3,4,5,6');

$selectedUsers = [];
if (!empty($_POST['selectedUsers']) && $_POST['selectedUsers'] !== 'none') {
    $selectedUsers = explode(',', $_POST['selectedUsers']);
}

$top       = str_replace("/var/www", "", $wmsDir);
$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsHome   = $_SESSION['wms']['wmsHome'];
$wmsDir    = get_cfg_var('wmsdir');

$ReceivingImg  = $wmsHome . "/assets/images/user-analytics-dashboard/Details/firstimg.png";
$ReceivingImg2 = $wmsHome . "/assets/images/user-analytics-dashboard/Details/secondimg.png";
$ReceivingImg3 = $wmsHome . "/assets/images/user-analytics-dashboard/Details/thirdimg.png";
$ReceivingImg4 = $wmsHome . "/assets/images/user-analytics-dashboard/Details/fourthimg.png";
$image1        = "$wmsAssets/images/table-sort.png";

if (!$wmsDir) {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");

$db  = new WMS_DB;
$top = str_replace("/var/www", "", $wmsDir);

$thisProgram = $_SERVER["SCRIPT_NAME"];

require_once "{$wmsInclude}/cl_Bluejay.php";
require_once "{$wmsInclude}/chk_login.php";
require_once "{$wmsInclude}/get_username.php";

$rc       = chk_login($wmsHome, $thisProgram);
$username = get_username();

$user_priv   = isset($spriv_thru) ? $spriv_thru : -1;
$title       = "Inventory Count Desktop";
$helpPage    = "inv_desk.pdf";
$pdflocation = "$wmsHome/pdftesting.pdf";

$pg        = new Bluejay;
$pg->title = $title;
if ($username != "") {
    $pg->User["Name"] = $username;
}

if (!function_exists('validate_date')) {
    function validate_date($date) {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) &&
               DateTime::createFromFormat('Y-m-d', $date) !== false;
    }
}


// $wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/UserDashboard_Srv.php";

$rest_url = "{$wmsServer}/UserDashboard_Srv.php";
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";


require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Overall Activity Details</title>

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/inventory_details.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/jquery.dataTables.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.css">

    <style>
    /* ── Summary Cards ─────────────────────────────────────── */
    .card-body .table-responsive table.dataTable {
        width: 100% !important;
    }

    .receiving-details-analytics__wrapper .row {
        justify-content: flex-end;
    }

    .receiving-details-analytics__card {
        background: #ffffff;
        border: 1px solid #e8edf3;
        border-radius: 14px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        transition: box-shadow 0.25s ease, transform 0.25s ease;
        height: 100%;
    }

    .receiving-details-analytics__icon-box {
        flex-shrink: 0;
        width: 58px;
        height: 58px;
        background: #f5f7fa;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .receiving-details-analytics__icon-box img {
        width: 38px;
        height: 38px;
        object-fit: contain;
    }

    .receiving-details-analytics__info {
        display: flex;
        flex-direction: column;
        margin-left: auto;
        align-items: flex-end;
        text-align: right;
    }

    .receiving-details-analytics__value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1a1f36;
        line-height: 1.2;
    }

    .receiving-details-analytics__label {
        font-size: 0.80rem;
        color: #8a94a6;
        margin-top: 3px;
        font-weight: 500;
        letter-spacing: 0.01em;
    }

    @media (max-width: 575px) {
        .receiving-details-analytics__card {
            padding: 14px 16px;
            gap: 12px;
        }

        .receiving-details-analytics__value {
            font-size: 1.25rem;
        }
    }

    /* ── Status rows ────────────────────────────────────────── */
    .po-status-1 {
        background-color: #dff0d8 !important;
    }

    .po-status-2 {
        background-color: #d9edf7 !important;
    }

    /* ── ALL Tables — shared header style ───────────────────── */
    #overallActivityTable thead th,
    #receivingTable thead th,
    #putawayTable thead th,
    #pickingTable thead th,
    #inventoryCountTable thead th {
        background-color: #4A6CBA29;
        font-size: 14px;
        color: #1F325E;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
    }

    /* ── ALL Tables — sorting icon ──────────────────────────── */
    #overallActivityTable thead th.sorting,
    #overallActivityTable thead th.sorting_asc,
    #overallActivityTable thead th.sorting_desc,
    #receivingTable thead th.sorting,
    #receivingTable thead th.sorting_asc,
    #receivingTable thead th.sorting_desc,
    #putawayTable thead th.sorting,
    #putawayTable thead th.sorting_asc,
    #putawayTable thead th.sorting_desc,
    #pickingTable thead th.sorting,
    #pickingTable thead th.sorting_asc,
    #pickingTable thead th.sorting_desc,
    #inventoryCountTable thead th.sorting,
    #inventoryCountTable thead th.sorting_asc,
    #inventoryCountTable thead th.sorting_desc {
        background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
        background-repeat: no-repeat !important;
        background-position: right 8px center !important;
        background-size: 14px 14px !important;
        padding-right: 24px !important;
        font-size: 14px;
        text-align: center;
    }

    /* ── ALL Tables — body cells ────────────────────────────── */
    #overallActivityTable tbody td,
    #receivingTable tbody td,
    #putawayTable tbody td,
    #pickingTable tbody td,
    #inventoryCountTable tbody td {
        text-align: right;
        font-size: 14px;
        vertical-align: middle;
    }

    /* ── ALL Tables — first column left-align (name col) ────── */
    #overallActivityTable tbody td:first-child,
    #receivingTable tbody td:first-child,
    #putawayTable tbody td:first-child,
    #pickingTable tbody td:first-child,
    #inventoryCountTable tbody td:first-child {
        text-align: left;
    }

    /* ── ALL Tables — links ─────────────────────────────────── */
    #overallActivityTable a.no-underline,
    #receivingTable a.no-underline,
    #putawayTable a.no-underline,
    #pickingTable a.no-underline,
    #inventoryCountTable a.no-underline {
        text-decoration: none;
        font-weight: 500;
    }

    /* ── Hide default DataTables sort arrows ────────────────── */
    table.dataTable thead .sorting:before,
    table.dataTable thead .sorting:after,
    table.dataTable thead .sorting_asc:before,
    table.dataTable thead .sorting_asc:after,
    table.dataTable thead .sorting_desc:before,
    table.dataTable thead .sorting_desc:after {
        display: none !important;
    }

    /* ── Empty message ──────────────────────────────────────── */
    .dataTables_empty {
        text-align: center !important;
        font-weight: 600;
        padding: 20px !important;
    }

    /* ── Tabs ───────────────────────────────────────────────── */
    .custom-tabs {
        display: flex;
        gap: 8px;
        border-bottom: 1px solid #e5e7eb;
        margin-bottom: 0;
        flex-wrap: wrap;
    }

    .custom-tabs .nav-link {
        border: 1px solid transparent;
        border-radius: 8px 8px 0 0;
        padding: 10px 18px;
        background: #f9fafb;
        color: #555;
        transition: all 0.3s ease;
        position: relative;
        top: 1px;
        white-space: nowrap;
    }

    .custom-tabs .nav-link:hover {
        border-color: #c7d2fe;
        background: #eef2ff;
        color: #4285F4;
    }

    .custom-tabs .nav-link.active {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-bottom: 1px solid #ffffff;
        color: #4285F4;
        font-weight: 600;
    }

    .custom-tab-content {
        border: 1px solid #e5e7eb;
        border-top: none;
        padding: 20px;
        border-radius: 0 10px 10px 10px;
        background: #ffffff;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
    }

    /* ── Overall Activity badge label ───────────────────────── */
    .overall-tab-badge {
        display: inline-block;
        font-size: 12px;
        background: #eef2ff;
        color: #4285F4;
        border-radius: 4px;
        padding: 1px 6px;
        margin-left: 6px;
        font-weight: 600;
        vertical-align: middle;
    }
    </style>
</head>

<body>
    <?php require_once("{$wmsDir}/INV/DashBordUI/navbarUserAnalytics.php"); ?>
    <?php require_once("{$wmsDir}/INV/DashBordUI/SidebarUserAnalytics.php"); ?>

    <!-- Hidden inputs for JS -->
    <input type="hidden" id="start_date" value="<?= htmlspecialchars($start_date) ?>" />
    <input type="hidden" id="end_date" value="<?= htmlspecialchars($end_date) ?>" />
    <input type="hidden" id="userIdsFromPHP"
        value="<?= htmlspecialchars(isset($_POST['selectedUsers']) ? $_POST['selectedUsers'] : '') ?>" />
    <input type="hidden" id="rest-url" value="<?php echo $rest_url; ?>" />
    <input type="hidden" id="wmsDefComp" value="<?php echo $_SESSION['wms']['company_num']; ?>" />
    <input type="hidden" id="HomeDirurl" value="<?php echo $wmsHome; ?>" />
    <input type="hidden" id="activityType" value="REC,RCV,PUT,MOV,PIC,INV" />
    <input type="hidden" id="UserActivityType" value="overallActivityTable" />
    <input type="hidden" id="view_type" value="<?= htmlspecialchars($view_type) ?>" />
    <input type="hidden" id="exclude_weekends" value="<?= htmlspecialchars($exclude_weekends) ?>" />
    <input type="hidden" id="weekdays" value="<?= htmlspecialchars($weekdays) ?>" />

    <div class="main-content" id="mainContent">
        <div class="container-fluid py-4">
            <div class="col-12 main-content-div1">

                <!-- Back button -->
                <div class="d-flex align-items-center gap-2 my-2 mt-md-0" style="cursor:pointer;" onclick="goBack()">
                    <img src="<?php echo $wmsAssets; ?>/images/left-arrow.png" alt="Back" style="width:26px;"
                        role="button" />
                    <p class="mb-0 fw-bold" style="font-size:1.25rem;margin-left:5px;">
                        Overall Activity Details
                    </p>
                </div>

                <!-- ── Overall Activity Table (always visible above tabs) ── -->
                <div class="card mb-3">
                    <div class="card-header" style="background:#f8f9fb; border-bottom:1px solid #e8edf3;">
                        <h6 class="mb-0 fw-bold" style="color:#1F325E; font-size:15px;">
                            Overall Activity
                            <span class="overall-tab-badge">All</span>
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="overallActivityTable" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Users</th>
                                        <th>Duration</th>
                                        <th>Total Scans</th>
                                        <th>Lines</th>
                                        <th>Qty</th>
                                        <th>Lines Per Hour</th>
                                        <th>Qty Per Hour</th>
                                        <th>Scans Per Hour</th>
                                        <th>Errors</th>
                                    </tr>
                                </thead>
                                <tbody id="overallActivityTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ── Tabs ── -->
                <ul class="custom-tabs nav" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#receiving">
                            Receiving
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#putaway">
                            Putaway
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#picking">
                            Picking
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#inventoryCount">
                            Inventory Count
                        </button>
                    </li>
                </ul>

                <div class="tab-content custom-tab-content">

                    <!-- RECEIVING -->
                    <div class="tab-pane fade show active" id="receiving">
                        <div class="card my-2">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="receivingTable" class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Receiving</th>
                                                <th>Duration</th>
                                                <th>Total Scan</th>
                                                <th>Lines</th>
                                                <th>Qty</th>
                                                <th>Lines Per Hour</th>
                                                <th>Qty Per Hour</th>
                                                <th>Scans Per Hour</th>
                                                <th>#Upc Added</th>
                                            </tr>
                                        </thead>
                                        <tbody id="receivingTableBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PUTAWAY -->
                    <div class="tab-pane fade" id="putaway">
                        <div class="card my-2">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="putawayTable" class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>PutAway</th>
                                                <th>Duration</th>
                                                <th>Total Scans</th>
                                                <th>Lines</th>
                                                <th>Qty</th>
                                                <th>Lines Per Hour</th>
                                                <th>Qty Per Hour</th>
                                                <th>Scans Per Hour</th>
                                            </tr>
                                        </thead>
                                        <tbody id="putawayTableBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PICKING -->
                    <div class="tab-pane fade" id="picking">
                        <div class="card my-2">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="pickingTable" class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Picking</th>
                                                <th>Duration</th>
                                                <th>Total Scans</th>
                                                <th>Lines</th>
                                                <th>Qty</th>
                                                <th>Lines Per Hour</th>
                                                <th>Qty Per Hour</th>
                                                <th>Scans Per Hour</th>
                                                <th>Lines Not Scanned</th>
                                                <th>Zero Picks</th>
                                                <th>Zero Picks Found</th>
                                                <th>Pick Accuracy</th>
                                            </tr>
                                        </thead>
                                        <tbody id="pickingTableBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- INVENTORY COUNT -->
                    <div class="tab-pane fade" id="inventoryCount">
                        <div class="card my-2">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="inventoryCountTable" class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Inventory Count</th>
                                                <th>Duration</th>
                                                <th>Total Scans</th>
                                                <th>Lines</th>
                                                <th>Qty</th>
                                                <th>Lines Per Hour</th>
                                                <th>Qty Per Hour</th>
                                                <th>Scans Per Hour</th>
                                                <th>Lines Not Scanned</th>
                                                <th>Variance</th>
                                                <th>Variance Found</th>
                                            </tr>
                                        </thead>
                                        <tbody id="inventoryCountTableBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                </div><!-- /tab-content -->

            </div>
        </div>
    </div>

    <script src="<?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.buttons.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/buttons.dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/js/jquery.dataTables.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/js/chart.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/moment.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.js"></script>
    <script src="<?php echo $wmsAssets; ?>/js/charts.loader.js"></script>

    <!-- ALWAYS LAST -->
    <script src="<?php echo $wmsHome; ?>/INV/js/UserAnalytics/OverallActivityUserAnalyticsDetails.js"></script>
</body>

</html>
