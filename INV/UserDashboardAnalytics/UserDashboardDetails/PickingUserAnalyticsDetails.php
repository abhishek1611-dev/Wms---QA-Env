<?php
//this is PickingUserAnalyticsDetails.php file
session_start();
require($_SESSION["wms"]["wmsConfig"]);
require_once("{$_SESSION['wms']['wmsInclude']}/chklogin.php");

// Initialize all request variables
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
function setRData($var, $fld, $def = "")
{
    return (is_array($var) && isset($var[$fld])) ? $var[$fld] : $def;
}
$start_date = isset($_GET['startDate']) ? $_GET['startDate'] : '';
$end_date = isset($_GET['endDate']) ? $_GET['endDate'] : '';
$view_type        = setRData($_GET, 'view_type', 'daily');
$exclude_weekends = setRData($_GET, 'exclude_weekends', 0);
$weekdays         = setRData($_GET, 'weekdays', '2,3,4,5,6');
// $selectedUsers = [];

// if (isset($_GET['selectedUsers']) && $_GET['selectedUsers'] !== '' && $_GET['selectedUsers'] !== 'none') {
//     $selectedUsers = explode(',', $_GET['selectedUsers']);
// }


$selectedUsers = [];
// if (!empty($_POST['selectedUsers']) && $_POST['selectedUsers'] !== 'none') {
//     $selectedUsers = explode(',', $_POST['selectedUsers']);
// }
if (!empty($_GET['selectedUsers']) && $_GET['selectedUsers'] !== 'none') {
    $selectedUsers = explode(',', $_GET['selectedUsers']);
}

$top = str_replace("/var/www", "", $wmsDir);


$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsDir = get_cfg_var('wmsdir');
$ReceivingImg = $wmsHome . "/assets/images/user-analytics-dashboard/Details/firstimg.png";
$ReceivingImg2 = $wmsHome . "/assets/images/user-analytics-dashboard/Details/secondimg.png";
$ReceivingImg3 = $wmsHome . "/assets/images/user-analytics-dashboard/Details/thirdimg.png";
$ReceivingImg4 = $wmsHome . "/assets/images/user-analytics-dashboard/Details/fourthimg.png";
$image1 = "$wmsAssets/images/table-sort.png";

if (!$wmsDir) {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");



$db = new WMS_DB;
$top = str_replace("/var/www", "", $wmsDir);

// Defining URLs and file paths
$thisProgram = $_SERVER["SCRIPT_NAME"];

require_once "{$wmsInclude}/cl_Bluejay.php";
require_once "{$wmsInclude}/chk_login.php";
require_once "{$wmsInclude}/get_username.php";

$rc = chk_login($wmsHome, $thisProgram);
$username = get_username();

$user_priv = isset($spriv_thru) ? $spriv_thru : -1;

$title = "Inventory Count Desktop";
$helpPage = "inv_desk.pdf";
$pdflocation = "$wmsHome/pdftesting.pdf";

$pg = new Bluejay;
$pg->title = $title;
if ($username != "") {
    $pg->User["Name"] = $username;
}

if (!function_exists('validate_date')) {
    function validate_date($date)
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && DateTime::createFromFormat('Y-m-d', $date) !== false;
    }
}



// $wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/UserDashboard_Srv.php";
$rest_url = "{$_SESSION['wms']['wmsServer']}/UserDashboard_Srv.php";

$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";

require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";


$req = [
    "action" => "employeesDrillDown",
    "companyID" => $_SESSION['wms']['company_num']
];
$ret = restSrv($rest_url_get_batch, $req);
$allemployees = json_decode($ret, true);

// Debug: Add these lines to see what's happening
error_log("Debug - start_date: " . $start_date);
error_log("Debug - end_date: " . $end_date);
error_log("Debug - GET start_date: " . (isset($_GET['start_date']) ? $_GET['start_date'] : 'not set'));
error_log("Debug - GET end_date: " . (isset($_GET['end_date']) ? $_GET['end_date'] : 'not set'));

$req = [
    "action" => "UserAnalyticsDetailsData",
    "companyID" => $_SESSION['wms']['company_num'],
     "startDate"     => $start_date,
    "endDate"       => $end_date,
    "activity_type" => "PIC",
     "selectedUsers" => $selectedUsers,
      "view_type" => $view_type,
    "exclude_weekends" => $exclude_weekends,
    "weekdays" => $weekdays
];
$ret = restSrv($rest_url_get_batch, $req);
$allemployeesDetailsData = json_decode($ret, true);
$summary = setRData($allemployeesDetailsData, 'summary', []);

$main_avg_parts_per_hour  = setRData($summary, 'main_avg_parts_per_hour', 0);
$main_avg_pieces_per_hour = setRData($summary, 'main_avg_pieces_per_hour', 0);
$main_avg_scans_per_hour  = setRData($summary, 'main_avg_scans_per_hour', 0);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Picking Details</title>

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/inventory_details.css">

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/jquery.dataTables.css">

    <!-- this is css link databale -->
    <!-- <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css"> -->
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/jquery.dataTables.min.css">

    <!-- start datepicker & user drodpown  code  -->
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.css">
    <!-- End datepicker & user drodpown  code  -->

    <style>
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
        /* 🔥 MAIN FIX */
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

    /* Responsive tweaks */
    @media (max-width: 575px) {
        .receiving-details-analytics__card {
            padding: 14px 16px;
            gap: 12px;
        }

        .receiving-details-analytics__value {
            font-size: 1.25rem;
        }
    }



    .po-status-1 {
        background-color: #dff0d8 !important;
    }

    .po-status-2 {
        background-color: #d9edf7 !important;
    }

    #inventoryTable thead th {
        background-color: #4A6CBA29;
        font-size: 14px;
        color: #1F325E;
    }

    #inventoryTable tbody td {
        font-size: 14px;
    }





    #inventoryTable thead th.sorting,
    #inventoryTable thead th.sorting_asc,
    #inventoryTable thead th.sorting_desc {

        background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
        background-repeat: no-repeat !important;
        background-position: right 8px center !important;
        background-size: 14px 14px !important;

        padding-right: 24px !important;
        font-size: 14px;
        text-align: center;

    }

    #inventoryTable tbody td {
        text-align: right;
        font-size: 14px;
    }

    #inventoryTable a.no-underline {
        text-decoration: none;
        font-weight: 500;
    }

    table.dataTable thead .sorting:before,
    table.dataTable thead .sorting:after,
    table.dataTable thead .sorting_asc:before,
    table.dataTable thead .sorting_asc:after,
    table.dataTable thead .sorting_desc:before,
    table.dataTable thead .sorting_desc:after {
        display: none !important;
    }

    .dataTables_empty {
        text-align: center !important;
        font-weight: 600;
        padding: 20px !important;
    }
    </style>




</head>

<body>

    <?php require_once("{$wmsDir}/INV/DashBordUI/navbarUserAnalytics.php"); ?>
    <?php require_once("{$wmsDir}/INV/DashBordUI/SidebarUserAnalytics.php"); ?>


    <input type="hidden" id="start_date" value="<?= htmlspecialchars($start_date) ?>" />
    <input type="hidden" id="end_date" value="<?= htmlspecialchars($end_date) ?>" />

    <input type="hidden" id="rest-url" value="<?php echo $rest_url; ?>" />
    <input type="hidden" id="wmsDefComp" value="<?php echo $_SESSION['wms']['company_num']; ?>" />
    <input type="hidden" id="HomeDirurl" value="<?php echo $wmsHome; ?>" />
    <input type="hidden" id="activityType" value="PIC">
    <input type="hidden" id="UserActivityType" value="picking">
    <input type="hidden" id="view_type" value=" <?= htmlspecialchars($view_type) ?> ">
    <input type="hidden" id="exclude_weekends" value=" <?= htmlspecialchars($exclude_weekends) ?> ">
    <input type="hidden" id="weekdays" value=" <?= htmlspecialchars($weekdays) ?> ">

    <div class="main-content" id="mainContent">
        <div class="container-fluid py-4">
            <div class="col-12 main-content-div1">

                <div class="d-flex align-items-center gap-2 my-2 mt-md-0" style="cursor: pointer;" onclick="goBack()">
                    <img src="<?php echo $wmsAssets; ?>/images/left-arrow.png" alt="Back" style="width: 26px;"
                        role="button" />
                    <p class="mb-0 fw-bold " style="font-size: 1.25rem;margin-left: 5px;">Picking</p>
                </div>

                <div class="receiving-details-analytics__wrapper">
                    <div class="row g-3">

                        <!-- Card 1: Lines Per Hour -->
                        <div class="col-md-4">
                            <div class="receiving-details-analytics__card">
                                <div class="receiving-details-analytics__icon-box">
                                    <img src="<?= $ReceivingImg2 ?>" alt="Parts Scanned Icon" />
                                </div>
                                <div class="receiving-details-analytics__info">
                                    <span class="receiving-details-analytics__value">
                                        <?= (int)$main_avg_parts_per_hour ?>
                                    </span>
                                    <span class="receiving-details-analytics__label">
                                        Lines Per Hour
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Qty Per Hour -->
                        <div class="col-md-4">
                            <div class="receiving-details-analytics__card">
                                <div class="receiving-details-analytics__icon-box">
                                    <img src="<?= $ReceivingImg3 ?>" alt="Pieces Scanned Icon" />
                                </div>
                                <div class="receiving-details-analytics__info">
                                    <span class="receiving-details-analytics__value">
                                        <?= (int)$main_avg_pieces_per_hour ?>
                                    </span>
                                    <span class="receiving-details-analytics__label">
                                        Qty Per Hour
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Card 3: Scans Per Hour -->
                        <div class="col-md-4">
                            <div class="receiving-details-analytics__card">
                                <div class="receiving-details-analytics__icon-box">
                                    <img src="<?= $ReceivingImg4 ?>" alt="Accuracy Icon" />
                                </div>
                                <div class="receiving-details-analytics__info">
                                    <span class="receiving-details-analytics__value">
                                        <?= (int)$main_avg_scans_per_hour ?>
                                    </span>
                                    <span class="receiving-details-analytics__label">
                                        Scans Per Hour
                                    </span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>





                <div class="card mt-2">
                    <div class="card-body">

                        <div class="table-responsive">

                            <table id="inventoryTable" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Picking</th>
                                        <th>Duration</th>
                                        <th>Total Scans</th>
                                        <th>Lines</th>
                                        <th>Lines Not Scanned</th>
                                        <th>Qty</th>
                                        <th>Lines Per Hour</th>
                                        <th>Qty Per Hour</th>
                                        <th>Scans Per Hour</th>
                                        <th>Zero Picks</th>
                                        <th>Zero Picks Found</th>
                                        <!-- <th>Pick Accurancy</th> -->
                                    </tr>
                                </thead>

                                <tbody id="inventoryTableBody"></tbody>

                            </table>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="<?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>

    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.buttons.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/buttons.dataTables.js"></script>

    <!-- using this link sorting arrow showing -->
    <!-- <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script> -->



    <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/js/jquery.dataTables.min.js"></script>

    <script src="<?php echo $wmsAssets; ?>/js/chart.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/moment.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.js"></script>
    <script src="<?php echo $wmsAssets; ?>/js/charts.loader.js"></script>

    <!-- CUSTOM JS ALWAYS LAST -->
    <script src="<?php echo $wmsHome; ?>/INV/js/UserAnalytics/ReceivingUserAnalyticsDetails.js"></script>



</body>

</html>
