<!-- Auge 18 -->

<?php
// inv_dashboard.php
require '../../config.php';
require_once("{$wmsDir}/config.php");

if (!isset($_SESSION["wms"])) {
    header("Location: ../../Login.php");
    exit();
}

// Initialize request variables safely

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
if (!function_exists('validate_date')) {
    function validate_date($date) {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
    }
}

// Get start and end date from query string or set default
$start_date = isset($_GET['start_date']) && validate_date($_GET['start_date']) 
    ? $_GET['start_date'] 
    : date('Y-m-d', strtotime('-1 day'));

$end_date = isset($_GET['end_date']) && validate_date($_GET['end_date']) 
    ? $_GET['end_date'] 
    : date('Y-m-d');

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>QA Warehouse Dashboard</title>


    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />   
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" rel="stylesheet" />
    -->

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/chart.min.js">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.css">

</head>

<body>

    <?php require_once('./navbar.php'); ?>
    <?php require_once('./Sidebar.php'); ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Dashboard Content -->
        <div class="container py-4">
            <div class="col-12 main-content-div1">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <!-- Left side: Warehouse Dashboard -->
                    <p class="mb-0 fw-bold" style="font-size: 1.25rem;">Warehouse Dashboard</p>

                    <!-- Right side: Date Range Picker -->
                    <div class="d-flex align-items-center gap-3">
                        <div class="input-group input-group-md bg-white rounded border" style="max-width: 250px;">
                            <input placeholder="Select Date Range" readonly type="text"
                                class="form-control bg-white py-2" id="daterangeselector" />
                            <span class="input-group-text text-secondary bg-white py-2" id="rangecalendarshow"
                                style="cursor: pointer;">
                                <i class="fa fa-calendar"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loading indicator -->
            <div id="loadingIndicator" style="display: none;" class="text-center mt-3">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p>Loading data...</p>
            </div>

            <div class="row mt-3">

                <?php
                    // Pass the date range into the component
                
                    require('./charts/OverAllActivity.php');
                ?>
                <?php
                    // Pass the date range into the component
                    require('./charts/Receiving.php');
                   
                ?>
                <?php
                    // Pass the date range into the component
                    require('./charts/Putaway.php');
                   
                ?>
                <?php
                    // Pass the date range into the component
                    require('./charts/Picking.php');
                   
                ?>
                <?php
                    // Pass the date range into the component
                    require('./charts/Packing.php');
                ?>
                <?php
                    // Pass the date range into the component
                    require('./charts/InventoryCount.php');
                ?>


            </div>
        </div>
    </div>


    <script>
    $(document).ready(function() {
        // Sidebar Toggle
        $('#sidebarToggle').on('click', function() {
            $('#sidebar').toggleClass('hide');
            $('#mainContent').toggleClass('full');
        });

        // Initialize DateRangePicker
        const initialStart = moment("<?php echo $start_date; ?>");
        const initialEnd = moment("<?php echo $end_date; ?>");
        console.log("Initial Start Date:", initialStart.format("YYYY-MM-DD"));
        console.log("Initial End Date:", initialEnd.format("YYYY-MM-DD"));

        $('#daterangeselector').daterangepicker({
            startDate: initialStart,
            endDate: initialEnd,
            opens: 'right',
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()]
            }
        }, function(start, end) {
            // Redirect to page with new date range
            const url = new URL(window.location.href);
            url.searchParams.set('start_date', start.format('YYYY-MM-DD'));
            url.searchParams.set('end_date', end.format('YYYY-MM-DD'));
            window.location.href = url.toString();
        });

        $('#daterangeselector').val(initialStart.format('MMMM D, YYYY') + ' - ' + initialEnd.format(
            'MMMM D, YYYY'));
    });
    </script>

    <!-- Google Charts loader -->
    <!-- JS includes -->
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script> -->

    <script src="<?php echo $wmsAssets; ?>/css/charts.loader.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/moment.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.js"></script>

</body>

</html>