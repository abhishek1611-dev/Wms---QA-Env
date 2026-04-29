<?php
// inv_dashboard.php

// Initialize all request variables
$thisprogram = basename($_SERVER["PHP_SELF"]);

foreach (array_keys($_REQUEST) as $w) {
    $$w = $_REQUEST[$w];
}
//error_reporting(0);

if (get_cfg_var('wmsdir') !== false)
    $wmsDir = get_cfg_var('wmsdir');
else {
    echo "<h1>WMS System is not Configured on this System</h1>";
    exit;
}

require("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/restSrv.php");



$db = new WMS_DB;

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

if (!function_exists('validate_date')) {
    function validate_date($date)
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && DateTime::createFromFormat('Y-m-d', $date) !== false;
    }
}

// Set default start_date and end_date to today if not provided or invalid
$start_date = (!empty($_GET['start_date']) && validate_date($_GET['start_date']))
    ? $_GET['start_date']
    : date('Y-m-d');
$end_date = (!empty($_GET['end_date']) && validate_date($_GET['end_date']))
    ? $_GET['end_date']
    : date('Y-m-d');

// Debug: Add these lines to see what's happening
error_log("Debug - start_date: " . $start_date);
error_log("Debug - end_date: " . $end_date);
error_log("Debug - GET start_date: " . (isset($_GET['start_date']) ? $_GET['start_date'] : 'not set'));
error_log("Debug - GET end_date: " . (isset($_GET['end_date']) ? $_GET['end_date'] : 'not set'));

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>QA Warehouse Dashboard</title>

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">

</head>

<body>
    <?php require_once('./navbar.php'); ?>
    <?php require_once('./Sidebar.php'); ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container py-4">
            <div class="col-12 main-content-div1">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <p class="mb-0 fw-bold" style="font-size: 1.25rem;">Warehouse Dashboard</p>

                    <div class="d-flex flex-wrap align-items-center gap-3">

                        <div class="input-group bg-white rounded border" style="width: 360px; max-width: 100%;">

                            <input placeholder="Select Date Range" readonly type="text"
                                class="form-control bg-white py-2" id="daterangeselector" />

                            <span class="input-group-text text-secondary bg-white py-2" id="rangecalendarshow"
                                style="cursor:pointer;">
                                <i class="fa fa-calendar"></i>
                            </span>
                        </div>

                        <!-- Clear Button -->
                        <button class="btn btn-secondary btn-sm py-1 px-3" id="clearfilter">Clear</button>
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
                // Pass $start_date & $end_date into each chart
                $GLOBALS['start_date'] = $start_date;
                $GLOBALS['end_date'] = $end_date;

                require('./charts/OverAllActivity.php');
                require('./charts/Receiving.php');
                require('./charts/Putaway.php');
                require('./charts/Picking.php');
                require('./charts/Packing.php');
                require('./charts/InventoryCount.php');
                require('./charts/Users.php');
                ?>
            </div>
        </div>
    </div>

    <script src="<?php echo $wmsAssets; ?>/js/chart.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/moment.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.js"></script>
    <script src="<?php echo $wmsAssets; ?>/js/charts.loader.js"></script>

    <script>
        // Use proper PHP escaping for JavaScript output
        const startDateFromPHP = <?php echo json_encode($start_date); ?>;
        const endDateFromPHP = <?php echo json_encode($end_date); ?>;

        console.log("start_date from PHP:", startDateFromPHP);
        console.log("end_date from PHP:", endDateFromPHP);
        console.log("Current URL:", window.location.href);

        $(document).ready(function() {
            // Sidebar Toggle
            $('#sidebarToggle').on('click', function() {
                $('#sidebar').toggleClass('hide');
                $('#mainContent').toggleClass('full');
            });

            // Initialize DateRangePicker
            const initialStart = moment(startDateFromPHP, "YYYY-MM-DD", true);
            const initialEnd = moment(endDateFromPHP, "YYYY-MM-DD", true);

            // Fallback to today if dates are invalid
            const startDate = initialStart.isValid() ? initialStart : moment();
            const endDate = initialEnd.isValid() ? initialEnd : moment();

            console.log("Moment start date:", startDate.format('YYYY-MM-DD'));
            console.log("Moment end date:", endDate.format('YYYY-MM-DD'));

            $('#daterangeselector').daterangepicker({
                startDate: startDate,
                endDate: endDate,
                opens: 'right',
                autoUpdateInput: true,
                locale: {
                    format: 'MMMM D, YYYY'
                },
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()]
                }
            }, function(start, end) {
                // Show loading indicator
                $('#loadingIndicator').show();

                const url = new URL(window.location.href);
                url.searchParams.set('start_date', start.format('YYYY-MM-DD'));
                url.searchParams.set('end_date', end.format('YYYY-MM-DD'));

                console.log("Navigating to:", url.toString());
                window.location.href = url.toString();
            });

            // Update input field with proper formatting
            $('#daterangeselector').val(
                startDate.format('MMMM D, YYYY') + ' - ' + endDate.format('MMMM D, YYYY')
            );
            $('#clearfilter').on('click', function() {
                const today = moment().format('YYYY-MM-DD');
                const url = new URL(window.location.href);

                // set both start_date and end_date = today
                url.searchParams.set('start_date', today);
                url.searchParams.set('end_date', today);

                console.log("Clear clicked → resetting filter to today:", today);

                window.location.href = url.toString();
            });
        });
    </script>
</body>

</html>
