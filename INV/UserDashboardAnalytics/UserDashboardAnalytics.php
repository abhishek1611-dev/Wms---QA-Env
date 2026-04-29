<?php
// UserDashboardAnalytics.php file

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
$wmsCompany = $_SESSION['wms']['wmsCompany'];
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
function setRData($var, $fld, $def = "")
{
    return (is_array($var) && isset($var[$fld])) ? $var[$fld] : $def;
}
// Set default start_date and end_date to today if not provided or invalid
// Default = Last 7 Days
$default_end = date('Y-m-d');
$default_start = date('Y-m-d', strtotime('-6 days'));

$start_date = (!empty($_GET['start_date']) && validate_date($_GET['start_date']))
    ? $_GET['start_date']
    : $default_start;

$end_date = (!empty($_GET['end_date']) && validate_date($_GET['end_date']))
    ? $_GET['end_date']
    : $default_end;

// ✅ SET GLOBALS (only here)
$GLOBALS['start_date'] = $start_date;
$GLOBALS['end_date']   = $end_date;

    // ================= NEW FILTERS (ADDED) =================
$view_type        = setRData($_GET, 'view_type', 'daily');
$exclude_weekends = setRData($_GET, 'exclude_weekends', 0);



if (!empty($weekdays)) {
    $weekdays = preg_replace('/[^0-9,]/', '', $weekdays);
}



//$wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/UserDashboard_Srv.php";
$rest_url = "{$wmsServer}/UserDashboard_Srv.php";
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";

require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";
$selectedUsers = [];

if (!empty($_GET['user_ids'])) {
    $selectedUsers = explode(',', $_GET['user_ids']);
}

$GLOBALS['selectedUsers'] = $selectedUsers;
$req = [
    "action" => "employeesDrillDown",
    "companyID" => $_SESSION['wms']['company_num']
];
$ret = restSrv($rest_url_get_batch, $req);
$allemployees = json_decode($ret, true);

$req1 = [
    "action" => "WeekdaysValues",
    "companyID" => $_SESSION['wms']['wmsDefComp']
];

$retdata = restSrv($rest_url_get_batch, $req1);

$weekdata = json_decode($retdata, true);

$copFlag = setRData($weekdata, 'cop_flag', null);

$selectedDays = [];
$dayMap = [2, 3, 4, 5, 6, 7, 1]; // Mon→2, Tue→3, Wed→4, Thu→5, Fri→6, Sat→7, Sun→1

if (!empty($copFlag) && $copFlag !== '0000000') {

    $flagStr = str_pad((string)$copFlag, 7, '0', STR_PAD_RIGHT);

    for ($i = 0; $i < 7; $i++) {
        if ($flagStr[$i] === '1') {
            $selectedDays[] = $dayMap[$i];
        }
    }

}

// Fallback: if copFlag was empty/null/all-zeros → default Mon–Fri
if (empty($selectedDays)) {
    $selectedDays = [2, 3, 4, 5, 6];
}
$weekdays = setRData($_GET, 'weekdays', implode(',', $selectedDays));

$weekdays = implode(',', $selectedDays);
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
    <title>User Analytics</title>

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">

    <style>
    input[type="checkbox"] {
        accent-color: #4285F4;
    }
    </style>
</head>

<body>
    <?php require_once('../DashBordUI/navbarUserAnalytics.php'); ?>
    <?php require_once('../DashBordUI/SidebarUserAnalytics.php'); ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container py-4">
            <div class="col-12 main-content-div1">

                <div class="d-flex justify-content-between align-items-center flex-wrap">

                    <!-- Left side -->
                    <p class="mb-0 fw-bold" style="font-size: 1.2rem;">
                        User Analytics Dashboard
                    </p>

                    <!-- Right side -->
                    <div class="d-flex align-items-center">

                        <!-- Users Dropdown -->
                        <div class="dropdown me-2" id="teamDropdownContainer">
                            <button class="dropdown-toggle" type="button" data-bs-toggle="dropdown"
                                aria-expanded="false" id="teamDropdownBtn">
                                Users
                            </button>

                            <ul class="dropdown-menu p-2" style="min-width:220px; max-height:300px; overflow-y:auto;">

                                <li>
                                    <label class="dropdown-item fw-bold">
                                        <input type="checkbox" id="selectAllUsers">
                                        Select All
                                    </label>
                                </li>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <?php if (!empty($allemployees['activeEmployees'])) { ?>
                                <?php foreach ($allemployees['activeEmployees'] as $emp) { 

                        $user_id = $emp['user_id'];
                        $full_name = $emp['first_name']." ".$emp['last_name'];
                    ?>

                                <li>
                                    <label class="dropdown-item">
                                        <input type="checkbox" class="team-checkbox" value="<?php echo $user_id; ?>"
                                            data-name="<?php echo htmlspecialchars($full_name); ?>">

                                        <?php echo htmlspecialchars($full_name); ?>
                                    </label>
                                </li>

                                <?php } ?>
                                <?php } else { ?>
                                <li>
                                    <span class="dropdown-item text-muted">No employees found</span>
                                </li>
                                <?php } ?>

                            </ul>
                        </div>

                        <!-- Date Range -->
                        <div class="input-group bg-white rounded border" style="width:360px;">
                            <input placeholder="Select Date Range" readonly type="text"
                                class="form-control bg-white py-2" id="daterangeselector" />

                            <span class="input-group-text text-secondary bg-white py-2" id="rangecalendarshow"
                                style="cursor:pointer;">
                                <i class="fa fa-calendar"></i>
                            </span>
                        </div>



                        <!-- ================= NEW FILTERS (ADDED) ================= -->

                        <!-- View Type -->
                        <select id="viewType" class="form-select form-select-sm ms-2" style="width:120px;height:38px;">
                            <option value="daily" <?php if($view_type=='daily') echo 'selected'; ?>>Daily</option>
                            <option value="weekly" <?php if($view_type=='weekly') echo 'selected'; ?>>Weekly</option>
                            <option value="monthly" <?php if($view_type=='monthly') echo 'selected'; ?>>Monthly</option>
                        </select>

                        <!-- Exclude Weekends -->
                        <!-- <div class="form-check ms-2">
                            <input class="form-check-input" type="checkbox" id="excludeWeekends"
                                <?php if($exclude_weekends==1) echo 'checked'; ?>>
                            <label class="form-check-label">No Weekends</label>
                        </div> -->

                        <!-- Weekday Filter -->
                        <div id="weekdayFilter" class="d-flex gap-1 ms-2">

                            <?php
    $days = [2=>'M',3=>'T',4=>'W',5=>'T',6=>'F',7=>'S',1=>'S'];
    $selectedDays = explode(',', $weekdays);

    foreach ($days as $val=>$label) {
        $checked = in_array($val, $selectedDays) ? 'checked' : '';
        echo "<label><input type='checkbox' value='{$val}' {$checked}> {$label}</label>";
    }
    ?>

                        </div>
                        <!-- Clear Button -->
                        <button class="btn btn-secondary btn-sm py-1 px-3 ms-2" id="clearfilter">
                            Clear
                        </button>

                    </div>

                </div>


                <!-- ROW 2 (Selected Users Row) -->
                <div class="mt-2">

                    <div id="selectedTeamContainer" class="d-flex flex-wrap gap-2"></div>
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
    // Pass globals
    $GLOBALS['start_date'] = $start_date;
    $GLOBALS['end_date'] = $end_date;
    $GLOBALS['selectedUsers'] = $selectedUsers;
    // ================= NEW GLOBALS (ADDED) =================
$GLOBALS['view_type'] = $view_type;
$GLOBALS['exclude_weekends'] = $exclude_weekends;
$GLOBALS['weekdays'] = $weekdays;
    ?>

                <div class="col-md-12">
                    <?php require('./charts/OverallProductivityTrends.php'); ?>
                </div>
                <div class="col-md-4">
                    <?php  require('./charts/OverallProductivity.php'); ?>
                </div>

                <div class="col-md-4">
                    <?php
         require('./charts/ReceivingUserAnalytics.php');
        require('./charts/PickingUserAnalytics.php');
        
        ?>
                </div>
                <div class="col-md-4">
                    <?php
                      require('./charts/PutAwayUserAnalytics.php');
         require('./charts/InventoryUserAnalytics.php');
     
        ?>
                </div>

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
    const userIdsFromPHP = <?php echo json_encode(isset($_GET['user_ids']) ? $_GET['user_ids'] : ""); ?>;

    $(document).ready(function() {

        let selectedUsers = [];

        ////////////////////////////////////////////////////////////
        // Restore selected users from URL
        ////////////////////////////////////////////////////////////

        if (userIdsFromPHP && userIdsFromPHP !== "none") {

            const idsArray = userIdsFromPHP.split(',');

            $('.team-checkbox').each(function() {

                const id = $(this).val();
                const name = $(this).data('name');

                if (idsArray.includes(id)) {
                    $(this).prop('checked', true);
                    selectedUsers.push({
                        id,
                        name
                    });
                }

            });

        } else if (userIdsFromPHP === "none") {

            $('.team-checkbox').prop('checked', false);

        } else {

            $('.team-checkbox').each(function() {

                const id = $(this).val();
                const name = $(this).data('name');

                $(this).prop('checked', true);
                selectedUsers.push({
                    id,
                    name
                });

            });

        }

        ////////////////////////////////////////////////////////////
        // Sync Select All checkbox
        ////////////////////////////////////////////////////////////

        const totalUsers = $('.team-checkbox').length;
        const checkedUsers = $('.team-checkbox:checked').length;

        if (checkedUsers === totalUsers && totalUsers > 0) {
            $('#selectAllUsers').prop('checked', true);
        } else {
            $('#selectAllUsers').prop('checked', false);
        }

        ////////////////////////////////////////////////////////////
        // Helper function
        ////////////////////////////////////////////////////////////

        function getSelectedUserIds() {
            return selectedUsers.map(u => u.id).join(',');
        }

        ////////////////////////////////////////////////////////////
        // Update dropdown button text
        ////////////////////////////////////////////////////////////

        function updateDropdownButton() {

            const count = selectedUsers.length;

            if (count === 0)
                $('#teamDropdownBtn').text('Users');
            else
                $('#teamDropdownBtn').text(`Users (${count})`);
        }

        ////////////////////////////////////////////////////////////
        // Render selected user tags
        ////////////////////////////////////////////////////////////

        function renderSelectedUsers() {

            const container = $('#selectedTeamContainer');
            container.empty();

            const totalUsers = $('.team-checkbox').length;
            const selectedCount = selectedUsers.length;

            if (selectedCount === totalUsers || selectedCount === 0) {
                container.closest('.mt-2').hide();
            } else {
                container.closest('.mt-2').show();
            }

            selectedUsers.forEach(function(user) {

                const tag = `
        <div class="team-tag" data-id="${user.id}">
            ${user.name}
            <span class="remove-team" style="cursor:pointer;">&times;</span>
        </div>`;

                container.append(tag);

            });

            updateDropdownButton();
        }

        ////////////////////////////////////////////////////////////
        // Update URL and reload
        ////////////////////////////////////////////////////////////


        function updateURLAndReload() {

            const url = new URL(window.location.href);

            const userIds = getSelectedUserIds();

            // USERS
            if (userIds.length > 0)
                url.searchParams.set('user_ids', userIds);
            else
                url.searchParams.set('user_ids', 'none');

            // DATE (keep existing)
            const picker = $('#daterangeselector').data('daterangepicker');
            if (picker) {
                url.searchParams.set('start_date', picker.startDate.format('YYYY-MM-DD'));
                url.searchParams.set('end_date', picker.endDate.format('YYYY-MM-DD'));
            }

            // ================= NEW FILTERS =================

            // View Type
            url.searchParams.set('view_type', $('#viewType').val());

            // Exclude Weekends
            url.searchParams.set('exclude_weekends',
                $('#excludeWeekends').is(':checked') ? 1 : 0
            );

            // Weekdays
            let selectedDays = [];
            $('#weekdayFilter input:checked').each(function() {
                selectedDays.push($(this).val());
            });

            url.searchParams.set('weekdays', selectedDays.join(','));

            window.location.href = url.toString();
        }
        // ================= NEW FILTER EVENTS =================

        // View type change
        $('#viewType').on('change', function() {
            updateURLAndReload();
        });

        // Exclude weekends toggle
        $('#excludeWeekends').on('change', function() {
            updateURLAndReload();
        });

        // Weekday selection
        $('#weekdayFilter input').on('change', function() {
            updateURLAndReload();
        });

        ////////////////////////////////////////////////////////////
        // Select All checkbox
        ////////////////////////////////////////////////////////////

        $(document).on('change', '#selectAllUsers', function() {

            selectedUsers = [];

            if ($(this).is(':checked')) {

                $('.team-checkbox').each(function() {

                    const id = $(this).val();
                    const name = $(this).data('name');

                    $(this).prop('checked', true);
                    selectedUsers.push({
                        id,
                        name
                    });

                });

            } else {

                $('.team-checkbox').prop('checked', false);

            }

            updateURLAndReload();

        });

        ////////////////////////////////////////////////////////////
        // Individual checkbox selection
        ////////////////////////////////////////////////////////////

        $(document).on('change', '.team-checkbox', function() {

            const id = $(this).val();
            const name = $(this).data('name');

            if ($(this).is(':checked')) {

                if (!selectedUsers.some(u => u.id == id)) {
                    selectedUsers.push({
                        id,
                        name
                    });
                }

            } else {

                selectedUsers = selectedUsers.filter(u => u.id != id);

            }

            const totalUsers = $('.team-checkbox').length;
            const checkedUsers = $('.team-checkbox:checked').length;

            $('#selectAllUsers').prop('checked', checkedUsers === totalUsers);

            renderSelectedUsers();
            updateURLAndReload();

        });

        ////////////////////////////////////////////////////////////
        // Remove tag click
        ////////////////////////////////////////////////////////////

        $(document).on('click', '.remove-team', function() {

            const id = $(this).parent().data('id');

            selectedUsers = selectedUsers.filter(u => u.id != id);

            $(`.team-checkbox[value="${id}"]`).prop('checked', false);

            $('#selectAllUsers').prop('checked', false);

            renderSelectedUsers();
            updateURLAndReload();

        });

        ////////////////////////////////////////////////////////////
        // Initial render
        ////////////////////////////////////////////////////////////

        renderSelectedUsers();

        ////////////////////////////////////////////////////////////
        // Sidebar toggle
        ////////////////////////////////////////////////////////////

        $('#sidebarToggle').on('click', function() {

            $('#sidebar').toggleClass('hide');
            $('#mainContent').toggleClass('full');

        });

        ////////////////////////////////////////////////////////////
        // Date Range Picker
        ////////////////////////////////////////////////////////////

        ////////////////////////////////////////////////////////////
        // Date Range Picker
        ////////////////////////////////////////////////////////////

        const initialStart = moment(startDateFromPHP, "YYYY-MM-DD", true);
        const initialEnd = moment(endDateFromPHP, "YYYY-MM-DD", true);

        const startDate = initialStart.isValid() ? initialStart : moment();
        const endDate = initialEnd.isValid() ? initialEnd : moment();

        // Detect which preset matches current start/end dates
        function detectActiveRange(start, end) {
            const ranges = {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()]
            };
            for (const [label, [rs, re]] of Object.entries(ranges)) {
                if (start.isSame(rs, 'day') && end.isSame(re, 'day')) {
                    return label;
                }
            }
            return null;
        }

        $('#daterangeselector').daterangepicker({
            startDate: startDate,
            endDate: endDate,
            opens: 'right',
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

            $('#loadingIndicator').show();

            const url = new URL(window.location.href);
            url.searchParams.set('start_date', start.format('YYYY-MM-DD'));
            url.searchParams.set('end_date', end.format('YYYY-MM-DD'));

            const userIds = getSelectedUserIds();
            if (userIds.length > 0)
                url.searchParams.set('user_ids', userIds);
            else
                url.searchParams.set('user_ids', 'none');

            window.location.href = url.toString();
        });

        // ✅ Fix: Correct the active range highlight EVERY TIME the dropdown opens
        $('#daterangeselector').on('show.daterangepicker', function(ev, picker) {

            const activeLabel = detectActiveRange(startDate, endDate);

            // Small delay to let the picker fully render its li elements
            setTimeout(function() {
                picker.container.find('.ranges li').each(function() {
                    if (activeLabel && $(this).text().trim() === activeLabel) {
                        $(this).addClass('active');
                    } else {
                        $(this).removeClass('active');
                    }
                });
            }, 10);

        });

        $('#daterangeselector').val(
            startDate.format('MMMM D, YYYY') + ' - ' + endDate.format('MMMM D, YYYY')
        );
        ////////////////////////////////////////////////////////////
        // Clear filter
        ////////////////////////////////////////////////////////////

        $('#clearfilter').on('click', function() {

            const end = moment(); // today
            const start = moment().subtract(6, 'days'); // last 7 days

            const url = new URL(window.location.href);

            // ✅ Set default 7 days
            url.searchParams.set('start_date', start.format('YYYY-MM-DD'));
            url.searchParams.set('end_date', end.format('YYYY-MM-DD'));

            // reset other filters
            url.searchParams.set('view_type', 'daily');
            url.searchParams.set('exclude_weekends', 0);

            // remove weekdays filter (fallback will apply from backend)
            url.searchParams.delete('weekdays');

            // OPTIONAL (recommended)
            url.searchParams.set('user_ids', 'none');

            window.location.href = url.toString();
        });
    });
    // In UserDashboardAnalytics.js — when clicking full_name to go to ReceivingUserAnalyticsDetails.php
    // append returnUrl = current page URL
    </script>
</body>

</html>
