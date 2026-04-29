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
$rest_url = "{$_SESSION['wms']['wmsServer']}/Dashboard_Srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];

// Defining URLs and file paths
$wmsAssets = $_SESSION['wms']['wmsAssets'];

$wmsHome = $_SESSION['wms']['wmsHome'];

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

$wmsHome = $_SESSION['wms']['wmsHome'];
//$wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_dashboard = "http://{$wmsIp}{$wmsServer}/Dashboard_Srv.php";
$start_date = isset($_GET['startDate']) ? $_GET['startDate'] : '';
$end_date = isset($_GET['endDate']) ? $_GET['endDate'] : '';
echo "<script>console.log('EmployeeStatics.php → Start Date: " . $start_date . " | End Date: " . $end_date . "');</script>";

$req = [
    "action" => "employeeStatistics",
    "companyID" => $_SESSION['wms']['wmsDefComp'],
    'startDate' => $start_date,
    'endDate' => $end_date
];

$ret = restSrv($rest_url_dashboard, $req);
$invBatches = json_decode($ret, true);
$recordsTotal = 0; // default
$recordsActiveEmpTotal = 0;

if (is_array($invBatches) && isset($invBatches['recordsTotal'])) {
    $recordsTotal = intval($invBatches['recordsTotal']);
}
// Extract active employees total
if (is_array($invBatches) && isset($invBatches['recordsActiveEmpTotal'])) {
    $recordsActiveEmpTotal = intval($invBatches['recordsActiveEmpTotal']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Employee Statistics Details</title>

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
        min-width: 100px !important;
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
        text-align: right !important;
        font-size: 14px;
        color: #212529;
    }

    #inventoryTable a.no-underline {
        text-decoration: none;
        font-weight: 500;
    }

    /* when user hover on the card */
    #totalEmployeeCard,
    #activeEmployeeCard {
        cursor: pointer;
    }

    #totalEmployeeCard:hover,
    #activeEmployeeCard:hover {
        cursor: pointer;

    }
    </style>

</head>

<body>

    <input type="hidden" id="rest-url" value="<?php echo $rest_url; ?>" />
    <input type="hidden" id="start_date" value="<?php echo htmlspecialchars($startDate); ?>" />
    <input type="hidden" id="end_date" value="<?php echo htmlspecialchars($endDate); ?>" />
    <input type="hidden" id="wmsDefComp" value="<?php echo $_SESSION['wms']['wmsDefComp']; ?>" />
    <input type="hidden" id="HomeDirurl" value="<?php echo  $_SESSION['wms']['wmsHome'] ?>" />


    <!-- Navbar & Sidebar -->
    <?php require_once("{$wmsDir}/INV/DashBordUI/navbar.php"); ?>
    <?php require_once("{$wmsDir}/INV/DashBordUI/Sidebar.php"); ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container py-4">
            <div class="col-12 main-content-div1">
                <div class="row d-flex justify-content-between align-items-center">
                    <div class="col-auto">
                        <h5 class="mb-0 fw-bold" style="font-size: 1.25rem;">Employee Statistics</h5>
                    </div>
                    <div class="col-auto d-flex align-items-center gap-2 mt-2 mt-md-0" style="cursor: pointer;"
                        onclick="goBack()">
                        <img src="<?php echo $wmsAssets; ?>/images/left-arrow.png" alt="Back" style="width: 26px;"
                            role="button" />
                        <p class="mb-0 fw-bold" style="font-size: 1.25rem;">Back</p>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <!-- Total Employees -->
                    <div class="col-12 col-sm-6 col-md-3">
                        <div id="totalEmployeeCard" class="employee_statistics-card">
                            <div class="employee_statistics-icon employee_statistics-yellow">
                                <!-- <i class="bi bi-people"></i> -->
                                <img src="<?php echo $wmsAssets; ?>/images/totalemp.jpeg" alt="Back"
                                    style="width: 28px;" role="button" />
                            </div>
                            <div class="employee_statistics-content">
                                <span class="stat-number"><?php echo htmlspecialchars($recordsTotal); ?></span>

                                <p class="stat-text">Total Employees</p>
                            </div>
                        </div>
                    </div>

                    <!-- Active Employees -->
                    <div class="col-12 col-sm-6 col-md-3">
                        <div id="activeEmployeeCard" class="employee_statistics-card">
                            <div class="employee_statistics-icon employee_statistics-green">
                                <img src="<?php echo $wmsAssets; ?>/images/gunactive.jpeg" alt="Back"
                                    style="width: 28px;" role="button" />
                            </div>
                            <div class="employee_statistics-content">
                                <span class="stat-number"><?php echo htmlspecialchars($recordsActiveEmpTotal); ?></span>
                                <p class="stat-text">Active Employees</p>
                            </div>
                        </div>
                    </div>

                    <!-- Productivity Rate -->
                    <!-- <div class="col-12 col-sm-6 col-md-3">
                        <div class="employee_statistics-card">
                            <div class="employee_statistics-icon employee_statistics-yellow">
                                <i class="bi bi-people"></i>
                            </div>
                            <div class="employee_statistics-content">
                                <span class="stat-number">0 Tasks/Hour</span>
                                <p class="stat-text">Productivity Rate</p>
                            </div>
                        </div>
                    </div> -->

                    <!-- Average Gun Time -->
                    <!-- <div class="col-12 col-sm-6 col-md-3">
                        <div class="employee_statistics-card">
                            <div class="employee_statistics-icon employee_statistics-green">
                                <i class="bi bi-clock"></i>
                            </div>
                            <div class="employee_statistics-content">
                                <span class="stat-number">0 Hours/Day</span>
                                <p class="stat-text">Average Gun Time</p>
                            </div>
                        </div>
                    </div> -->
                </div>


                <!-- Start Filter Code  -->
                <!-- Button trigger modal -->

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
                <div class="card mt-3">

                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center pt-1">
                            <!-- Left side -->
                            <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                                <p class="mb-0 fw-bold me-md-4 me-2" style="font-size: 1rem; white-space: nowrap;">
                                    Total
                                    Employess
                                </p>
                                <img src="<?php echo $wmsAssets; ?>/images/filter-icon.png" alt="Filter"
                                    style="cursor: pointer; width: 20px;" role="button" data-bs-toggle="modal"
                                    data-bs-target="#exampleModal" />
                                <p class="mb-0 fw-bold" style="font-size: 1rem;">Filter</p>
                            </div>

                        </div>

                        <div class="table-responsive mt-2">
                            <table id="inventoryTable" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Employee ID</th>
                                        <th>Username</th>
                                        <th>Task</th>
                                        <th>Last Active On</th>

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
    <!-- JS: correct order -->
    <script type="text/javascript" src=" <?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>

    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.buttons.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/buttons.dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $wmsHome; ?>/INV/js/EmployeeStatistics.js"></script>

    <script>
    $(document).ready(function() {
        // Sidebar Toggle
        $('#sidebarToggle').on('click', function() {
            $('#sidebar').toggleClass('hide');
            $('#mainContent').toggleClass('full');
        });
    });
    </script>
</body>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

</html>
