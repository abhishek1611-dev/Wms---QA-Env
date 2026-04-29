<!-- July 29 dashboard without ajax added inventory done without ajax and filter -->

<?php
// inv_dashboard.php
require '../../config.php';
require_once("{$wmsDir}/config.php");


if (!isset($_SESSION["wms"])) {
    header("Location: ../../Login.php");
    exit();
}

// Initialize request variables safely
foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}

$wmsHome = $_SESSION['wms']['wmsHome'];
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

$wmsAssets = $_SESSION['wms']['wmsAssets'];

// start php request server code

$wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/Dashboard_Srv.php";
$rest_url = "{$wmsServer}/Dashboard_Srv.php";
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/get_option.php");
$db     = new WMS_DB();
$host_qty_option_val = get_option($db, 0, 9105);
require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";





?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>QA Warehouse Dashboard</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />

    <!-- Daterangepicker CSS - only load once -->
    <link href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">

</head>

<body>


    <?php require_once('./navbar.php');  ?>
    <!-- Sidebar -->
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <!-- Search box with right-aligned icon -->
        <div class="px-3 py-3">
            <div class="position-relative">
                <input type="text" class="form-control ps-3 pe-5" placeholder="Search" aria-label="Search">
                <span class="position-absolute top-50 end-0 translate-middle-y pe-3 pointer-events-none text-muted">
                    <i class="fas fa-search"></i>
                </span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="#" class="nav-link active">
                <span class="span1"><i class="fas fa-th-large me-2"></i> Dashboard</span>
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-truck me-2"></i> Incoming
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-shipping-fast me-2"></i> Outgoing
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-boxes me-2"></i> Inventory Control
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-tags me-2"></i> Labels
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-chart-bar me-2"></i> Reports
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-radio me-2"></i> RF User Menu
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-cog me-2"></i> System Setup Utilities
            </a>
        </nav>
    </div>


    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->

        <!-- Dashboard Content -->
        <!-- Inside main-content container-fluid -->
        <div class="container py-4">
            <div class="col-12 main-content-div1">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <!-- Left side: Warehouse Dashboard -->
                    <p class="mb-0 fw-bold" style="font-size: 1.25rem;">Warehouse Dashboard</p>

                    <!-- Right side: Date Range Picker and Filter dropdown -->
                    <div class="d-flex align-items-center gap-3">
                        <!-- Date Range Picker -->
                        <div class="input-group input-group-md bg-white rounded border" style="max-width: 250px;">
                            <input placeholder="Select Date Range" readonly type="text"
                                class="form-control bg-white py-2" id="daterangeselector" />
                            <span class="input-group-text text-secondary bg-white py-2" id="rangecalendarshow"
                                style="cursor: pointer;">
                                <i class="fa fa-calendar"></i>
                            </span>
                        </div>

                        <!-- Filter Dropdown -->
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle p-2" type="button"
                                id="filterDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="https://img.icons8.com/ios/50/filter--v1.png" alt="Filter" width="25"
                                    height="25" />
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="filterDropdownBtn"
                                style="min-width: 150px;">
                                <li><a class="dropdown-item" href="#">Option 1</a></li>
                                <li><a class="dropdown-item" href="#">Option 2</a></li>
                            </ul>
                        </div>
                    </div>
                </div>


            </div>
            <div class="row mt-3 ">
                <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center">
                    <div class="card dashboard-card h-100 shadow-sm" style="max-width: 380px; width: 100%;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="font-size: 1.2rem;">Overall Activity</span>
                            <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex align-items-center justify-content-center"
                            style="min-height: 200px;">
                            <div id="piechart" style="width:150px;height:150px;"></div>
                            <div class="ms-4">
                                <ul class="chart-legend list-unstyled mb-0">
                                    <iframe frameborder="0" scrolling="no" height="200" name="activity"
                                        src="<?= $wmsHome ?>/charts/wmspie.php"></iframe>


                                </ul>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- Receiving  code -->

                <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center">
                    <div class="card dashboard-card h-100 shadow-sm" style="max-width: 380px; width: 100%;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="font-size: 1.2rem;">Receiving </span>
                            <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                        <div class="d-flex justify-content-between mb-2 px-3 mt-3">
                            <span>Total Order On Dock</span>
                            <span><b>200</b></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 px-3">
                            <span>Order In Progress</span>
                            <span><b>120</b></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-center">
                            <div id="piechart"></div>
                            <div>
                                <ul class="chart-legend list-unstyled mb-0">
                                    <iframe frameborder="0" scrolling="no" height="200" name="activity"
                                        src="<?= $wmsHome ?>/INV/DashBordUI/charts/receiving_pogressBar.php"></iframe>



                                </ul>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Putaway  code -->

                <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2">
                    <div class="card dashboard-card h-100 shadow-sm" style="max-width: 380px; width: 100%;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="font-size: 1.2rem;">Putaway </span>
                            <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                        <div class="d-flex justify-content-between mb-2 px-3 mt-3">
                            <span>Total Order On Dock</span>
                            <span><b>400</b></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 px-3">
                            <span>Order Packed</span>
                            <span><b>150</b></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-center">
                            <div id="piechart"></div>
                            <div>
                                <ul class="chart-legend list-unstyled mb-0">
                                    <iframe frameborder="0" scrolling="no" height="200" name="activity"
                                        src="<?= $wmsHome ?>/INV/DashBordUI/charts/Putaway.php"></iframe>



                                </ul>
                            </div>
                        </div>
                    </div>

                </div>




                <!-- Picking -->
                <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2">
                    <div class="card dashboard-card h-100 shadow-sm" style="max-width: 380px; width: 100%;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="font-size: 1.2rem;">Picking </span>
                            <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                        <div class="d-flex justify-content-between mb-2 px-3 mt-3">
                            <span>Total Order </span>
                            <span><b>400</b></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 px-3">
                            <span>Order Packed</span>
                            <span><b>150</b></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-center">
                            <div id="piechart"></div>
                            <div>
                                <ul class="chart-legend list-unstyled mb-0">
                                    <iframe frameborder="0" scrolling="no" height="200" name="activity"
                                        src="<?= $wmsHome ?>/INV/DashBordUI/charts/Picking.php"></iframe>



                                </ul>
                            </div>
                        </div>
                    </div>

                </div>
                <!-- Packing/Staging  code -->

                <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2">
                    <div class="card dashboard-card h-100 shadow-sm" style="max-width: 380px; width: 100%;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="font-size: 1.2rem;">Packing/Staging </span>
                            <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                        <div class="d-flex justify-content-between mb-2 px-3 mt-3">
                            <span>Total Order On Dock</span>
                            <span><b>400</b></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 px-3">
                            <span>Order Packed</span>
                            <span><b>150</b></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-center">
                            <div id="piechart"></div>
                            <div>
                                <ul class="chart-legend list-unstyled mb-0">
                                    <iframe frameborder="0" scrolling="no" height="200" name="activity"
                                        src="<?= $wmsHome ?>/INV/DashBordUI/charts/Packing.php"></iframe>



                                </ul>
                            </div>
                        </div>
                    </div>

                </div>









                <!-- Inventory COunt -->

                <?php
                
                $req = [
                    "action" => "InventoryCount",   
                    "companyID" => $_SESSION['wms']['wmsDefComp']
                ];
                $ret = restSrv($rest_url_get_batch, $req);
                $invTotalCount = json_decode($ret, true);
                $totalBin = isset($invTotalCount['totalBin']) ? $invTotalCount['totalBin'] : "0";
                $totalParts = isset($invTotalCount['totalParts']) ? $invTotalCount['totalParts'] : "0";
              
                //totalscanned bin and Parts 
                $req2 = [
                    "action" => "getTotalScannedPartsAndBins",   
                    "companyID" => $_SESSION['wms']['wmsDefComp']
                ];
               // FIXED: Change from $totalscannebinandparts to $ret2 for correct JSON decoding
                $ret2 = restSrv($rest_url_get_batch, $req2);
                $invBinPartCount = json_decode($ret2, true);

                $totalBinScanned = isset($invBinPartCount['totalBinScanned']) ? $invBinPartCount['totalBinScanned'] : "0";
                $totalPartsScanned = isset($invBinPartCount['totalPartsScanned']) ? $invBinPartCount['totalPartsScanned'] : "0";
                $totalPartsQtyScanned = isset($invBinPartCount['totalPartsQtyScanned']) ? $invBinPartCount['totalPartsQtyScanned'] : "0";
                
                                ?>


                <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center mt-2">
                    <div class="card dashboard-card h-100 shadow-sm" style="max-width: 380px; width: 100%;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="font-size: 1.2rem;">Inventory Count</span>
                            <button class="btn btn-sm p-1 border-0 bg-transparent" style="font-size: 1.3rem;">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                        <div class="d-flex justify-content-between mb-1 px-3 mt-3">
                            <span>Total Bins To Count</span>
                            <span><b><?php echo $totalBin; ?></b></span>
                        </div>
                        <div class="d-flex justify-content-between px-3">
                            <span>Total Parts To Count</span>
                            <span><b><?php echo $totalParts; ?></b></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-center">
                            <div id="piechart"></div>
                            <div>
                                <ul class="chart-legend list-unstyled mb-0">

                                    <iframe frameborder="0" scrolling="no" name="activity" src="/wms/INV/DashBordUI/charts/InventoryCount.php?
        totalBin=<?= $totalBin ?>&
        totalParts=<?= $totalParts ?>& 
        totalBinScanned=<?= $totalBinScanned ?>&
        totalPartsScanned=<?= $totalPartsScanned ?>&
        totalPartsQtyScanned=<?= $totalPartsQtyScanned ?>">
                                    </iframe>


                                </ul>
                            </div>
                        </div>
                    </div>

                </div>
                <!-- repeat cards similarly -->
            </div>


            <div class="col-12">
                <div class="card user-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Users</h6>

                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-2 col-sm-6 mb-2">
                                <div class="metric-label">Total Users</div>
                                <div class="metric-number">25</div>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-2">
                                <div class="metric-label text-danger">Receiving</div>
                                <div class="metric-number text-danger">5</div>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-2">
                                <div class="metric-label text-warning">Putaway</div>
                                <div class="metric-number text-warning">3</div>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-2">
                                <div class="metric-label text-primary">Picking</div>
                                <div class="metric-number text-primary">8</div>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-2">
                                <div class="metric-label text-success">Counting</div>
                                <div class="metric-number text-success">9</div>
                            </div>
                        </div>
                        <div class="user-bar rounded">
                            <div class="h-100 bg-danger rounded-start" style="width: 20%;"></div>
                            <div class="h-100 bg-warning" style="width: 12%;"></div>
                            <div class="h-100 bg-primary" style="width: 32%;"></div>
                            <div class="h-100 bg-success rounded-end" style="width: 36%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    </div>

    <!-- JS includes - jQuery first -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Moment.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>

    <!-- Daterangepicker JS -->
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

    <script>
    $(document).ready(function() {
        // Sidebar Toggle
        $('#sidebarToggle').on('click', function() {
            $('#sidebar').toggleClass('hide');
            $('#mainContent').toggleClass('full');
        });

        // Show/Hide Date Range Picker input
        $('#showDateRange').on('click', function() {
            $('#dateRangeContainer').slideToggle();
            $(this).hide();
        });

        // Initialize DateRangePicker on input
        var start = moment().subtract(1, 'days');
        var end = moment();

        $('#daterangeselector').daterangepicker({
            startDate: start,
            endDate: end,
            opens: 'right',
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()]
            }
        }, function(start, end) {
            $('#daterangeselector').val(start.format('MMMM D, YYYY') + ' - ' + end.format(
                'MMMM D, YYYY'));
            // Add your filter logic here if needed
            console.log("Selected date range: ", start.format("YYYY-MM-DD"), end.format("YYYY-MM-DD"));
        });

        $('#daterangeselector').val(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));

        // Search filter button
        $('#searchfilter').on('click', function() {
            let dateRange = $('#daterangeselector').val();
            console.log('Search filter with date range:', dateRange);
            // Your search/filter functionality here
        });

        // Clear filter button
        $('#clearfilter').on('click', function() {
            let defaultStart = moment().subtract(1, 'days');
            let defaultEnd = moment();
            $('#daterangeselector').data('daterangepicker').setStartDate(defaultStart);
            $('#daterangeselector').data('daterangepicker').setEndDate(defaultEnd);
            $('#daterangeselector').val(defaultStart.format('MMMM D, YYYY') + ' - ' + defaultEnd.format(
                'MMMM D, YYYY'));
            // Your clear/reset filter functionality here
            console.log('Filter cleared');
        });

        // Initialize your charts here if you have them
        // initializeCharts();
    });


    $('.sidebar-nav .nav-link').on('click', function() {
        if (window.innerWidth < 992) { // check mobile/tablet breakpoint (Bootstrap lg)
            $('#sidebar').addClass('hide');
            $('#mainContent').addClass('full');
        }
    });
    </script>


    <!-- Google Charts loader -->
    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>


</body>

</html>