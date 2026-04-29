<?php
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
$startDate = isset($_GET['startDate']) ? $_GET['startDate'] : '';
$endDate = isset($_GET['endDate']) ? $_GET['endDate'] : '';

echo "<script>console.log('Inventory Details.php → Start Date: " . $startDate . " | End Date: " . $endDate . "');</script>";

// For safety, you can sanitize or validate the dates here if needed


$top = str_replace("/var/www", "", $wmsDir);

// Defining URLs and file paths
$wmsAssets = $_SESSION['wms']['wmsAssets'];
$image1 = "$wmsAssets/images/table-sort.png";
$filterImg = "$wmsAssets/images/filter-icon.png";


$wmsHome = $_SESSION['wms']['wmsHome'];
$rest_url  = "{$_SESSION['wms']['wmsServer']}/Dashboard_Srv.php";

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


//Start Putaway Card code 
require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";

require_once("../getData.php");
require_once("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/get_option.php");
$db     = new WMS_DB();

if (isset($_SESSION['wms']['wmsDefComp'])) {
    $company_num = $_SESSION['wms']['wmsDefComp'];
} else {
    $company_num = 1;
}

// $wmsIp = $_SERVER['HTTP_HOST'];

$rest_url_path = "http://{$wmsIp}{$wmsServer}/Dashboard_Srv.php";


$req = [
    'action' => 'putaway_DrillDown',
    'start_date' => $startDate,
    'end_date' => $endDate,
    'company_num' => $company_num
];

$ret = restSrv($rest_url_path, $req);
$data = json_decode($ret, true);

$totalQtyReceived   = isset($data['totalQtyReceived']) ? (int)$data['totalQtyReceived'] : 0;
$totalPartsReceived = isset($data['totalPartsReceived']) ? (int)$data['totalPartsReceived'] : 0;
$toPutaway           = isset($data['toPutaway']) ? (int)$data['toPutaway'] : 0;
$toPutAwaySumCount   = isset($data['toPutAwaySumCount']) ? (int)$data['toPutAwaySumCount'] : 0;

/**
 * Total = received + putaway
 * (works even if totalQtyReceived = 0)
 */
$totalReceivedSumQty = $totalQtyReceived + $toPutAwaySumCount;
$total_Pieces_ToReceived = $totalQtyReceived + $toPutAwaySumCount;
/**
 * If totalPartsReceived is zero,
 * totalReceivedSumQty must be zero
 */
if ($totalPartsReceived === 0) {
    $totalReceivedSumQty = 0;
}
/**
 * Step 1: Calculate Putaway %
 */

// $putawayPercentWithDecimal = ($totalReceivedSumQty > 0)
//     ? (float) round(($toPutAwaySumCount / $totalReceivedSumQty) * 100, 1)
//     : 0.0;

$putawayPercentWithDecimal = ($totalReceivedSumQty > 0)
    ? (int)(($toPutAwaySumCount / $totalReceivedSumQty) * 100)
    : 0;


$putawayPercent = ($totalReceivedSumQty > 0)
    ? (int)(($toPutAwaySumCount / $totalReceivedSumQty) * 100)
    : 0;

/**
 * Step 2: Remaining %
 */
$targetValue = 100 - $putawayPercent;
if ($putawayPercent == 0) {
    $targetValue = 0;
} else {
    $targetValue = 100 - $putawayPercent;
}
$putawayPercentWithDecimal = $targetValue;


//passing zero static temparay we are not using 
// $putawayQty = 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Putaway Details</title>

    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/inventory_details.css">

    <!-- DataTables + Buttons -->
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/jquery.dataTables.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/buttons.dataTables.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/font-awesome.min.css">

    <style>
        .text-right {
            text-align: right;
        }

        /* Default state: any sortable header */
        #inventoryTable thead th.dt-orderable-asc,
        #inventoryTable thead th.dt-orderable-desc {
            background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
            background-repeat: no-repeat;
            background-position: right 8px center;
            background-size: 14px 14px;
            padding-right: 24px !important;
            font-size: 14px;
            color: #1F325E;
            /* text-align: center; */
            background-color: #4A6CBA29 !important;
        }

        /* Ascending */
        #inventoryTable thead th.dt-ordering-asc {
            background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
        }

        /* Descending */
        #inventoryTable thead th.dt-ordering-desc {
            background-image: url('<?php echo $wmsAssets; ?>/images/table-sort.png') !important;
        }

        #inventoryTable tbody td {
            /* text-align: left; */
            font-size: 14px;
            color: #212529;
        }

        #inventoryTable a.no-underline {
            text-decoration: none;
            font-weight: 500;
        }
    </style>


</head>

<body>
    <input type="hidden" id="rest-url" value="<?php echo $rest_url; ?>" />
    <input type="hidden" id="start_date" value="<?php echo htmlspecialchars($startDate); ?>" />
    <input type="hidden" id="end_date" value="<?php echo htmlspecialchars($endDate); ?>" />
    <input type="hidden" id="wmsDefComp" value="<?php echo $_SESSION['wms']['wmsDefComp']; ?>" />
    <input type="hidden" id="HomeDirurl" value="<?php echo  $_SESSION['wms']['wmsHome'] ?>" />
    <input type="hidden" id="toPutAwaySumCount" value="<?php echo $toPutAwaySumCount; ?>" />
    <input type="hidden" id="putawayPercentWithDecimal" value="<?php echo $putawayPercentWithDecimal; ?>" />
    <input type="hidden" id="totalQtyReceived" value="<?php echo $totalQtyReceived; ?>" />


    <!-- Navbar & Sidebar -->
    <?php require_once("{$wmsDir}/INV/DashBordUI/navbar.php"); ?>
    <?php require_once("{$wmsDir}/INV/DashBordUI/Sidebar.php"); ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container-fluid py-4">
            <div class="col-12 main-content-div1">

                <!-- Start Filter Code  -->
                <!-- Button trigger modal -->
                <div class="d-flex flex-wrap justify-content-between align-items-center pt-1">
                    <!-- Left side -->
                    <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                        <p class="mb-0 fw-bold me-md-4 me-2" style="font-size: 1.25rem; white-space: nowrap;">Putaway
                        </p>
                        <img src="<?php echo $wmsAssets; ?>/images/filter-icon.png" alt="Filter"
                            style="cursor: pointer; width: 25px;" role="button" data-bs-toggle="modal"
                            data-bs-target="#exampleModal" />
                        <p class="mb-0 fw-bold" style="font-size: 1rem;">Filter</p>
                    </div>

                    <!-- Right side -->
                    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0" style="cursor: pointer;"
                        onclick="goBack()">
                        <img src="<?php echo $wmsAssets; ?>/images/left-arrow.png" alt="Back" style="width: 26px;"
                            role="button" />
                        <p class="mb-0 fw-bold" style="font-size: 1.25rem;">Back</p>
                    </div>
                </div>


                <div class="row d-flex justify-content-end">

                    <div class="col-md-4 mt-1">
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Total Pieces Received - </span>
                                <b id="receivingTotalBinDisplay"
                                    class="ms-auto"><?php echo  $total_Pieces_ToReceived; ?></b>
                            </li>

                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Total Pieces To Putaway - </span>
                                <b id="receivingTotalPartsDisplay" class="ms-auto"><?php echo $toPutAwaySumCount; ?></b>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>% Completed - </span>
                                <b id="receivingTotalPartsDisplay" class="ms-auto"><?php echo $targetValue; ?>%</b>
                            </li>


                        </ul>
                    </div>
                </div>
                <!-- Modal -->
                <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                        <div class="modal-content">
                            <div class="modal-body inventoryDetails-filter-modal mx-auto">
                                <div>
                                    <div id="inventoryDetails-filters-container" class="w-100">
                                        <div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">
                                            No Filters applied
                                        </div>
                                    </div>
                                    <button class="inventoryDetails-add-filter-btn mt-3"
                                        id="inventoryDetails-add-filter-btn" type="button">
                                        <i class="fa fa-plus"></i> Add filter
                                    </button>
                                    <div class="inventoryDetails-btn-group mt-3 d-flex justify-content-end gap-2">
                                        <button class="btn btn-outline-secondary btn-sm" type="button"
                                            data-bs-dismiss="modal" id="filterCanclebtn">CANCEL</button>
                                        <button class="btn btn-primary btn-sm" type="button"
                                            id="filterSubmitdata">OK</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- End Filter Code  -->
                <div class="card">
                    <div class="card-body">

                        <div class="table-responsive">
                            <table id="inventoryTable" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Zone</th>
                                        <th>Tote Code</th>
                                        <th>Tote Type</th>
                                        <th>Last Location</th>
                                        <th># of Parts</th>
                                        <th>Total Quantity</th>
                                        <th>Last Adjusted</th>
                                        <th>Elapsed</th>
                                        <th>% Completed</th>
                                    </tr>
                                </thead>

                            </table>
                        </div>

                    </div>
                </div>



            </div>
        </div>
    </div>



    <!-- JS: correct order -->
    <script type="text/javascript" src=" <?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>

    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.buttons.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/buttons.dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $wmsHome; ?>/INV/js/PutAwayDetail.js"></script>

    <script>
        $(document).ready(function() {
            // Sidebar Toggle
            $('#sidebarToggle').on('click', function() {
                $('#sidebar').toggleClass('hide');
                $('#mainContent').toggleClass('full');
            });
        });
        // const HomeDirurl = '<?php echo addslashes($wmsHome); ?>';
    </script>
</body>

</html>
