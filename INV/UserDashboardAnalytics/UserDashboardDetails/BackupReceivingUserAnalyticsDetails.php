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
$start_date = isset($_GET['startDate']) ? $_GET['startDate'] : '';
$end_date = isset($_GET['endDate']) ? $_GET['endDate'] : '';
$selectedUsers = [];

if (isset($_GET['selectedUsers']) && $_GET['selectedUsers'] !== '' && $_GET['selectedUsers'] !== 'none') {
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
// $start_date = (!empty($_GET['start_date']) && validate_date($_GET['start_date']))
//     ? $_GET['start_date']
//     : date('Y-m-d');
// $end_date = (!empty($_GET['end_date']) && validate_date($_GET['end_date']))
//     ? $_GET['end_date']
//     : date('Y-m-d');
function setRData($var, $fld, $def = "")
{
    return (is_array($var) && isset($var[$fld])) ? $var[$fld] : $def;
}
$wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/UserDashboard_Srv.php";
$rest_url = "{$wmsServer}/UserDashboard_Srv.php";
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
    "activity_type" => ["REC", "RCV"],
     "selectedUsers" => $selectedUsers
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
    <title>Receiving Details</title>

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/dashboard_ui.css">
    <link rel="stylesheet" href="<?php echo $wmsHome; ?>/INV/css/inventory_details.css">

    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/css/jquery.dataTables.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">


    <!-- start datepicker & user drodpown  code  -->
    <link rel="stylesheet" href="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.css">
    <!-- End datepicker & user drodpown  code  -->

    <style>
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
        text-align: left;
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


    <div class="main-content" id="mainContent">
        <div class="container-fluid py-4">
            <div class="col-12 main-content-div1">


                <!-- start datepicker & user drodpown  code  -->

                <div class="d-flex justify-content-end align-items-center flex-wrap my-3">

                    <!-- <div class="dropdown me-2" id="teamDropdownContainer">
                        <button class="dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                            id="teamDropdownBtn">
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
                    </div> -->

                    <!-- Date Range -->
                    <!-- <div class="input-group bg-white rounded border" style="width:360px;">
                        <input placeholder="Select Date Range" readonly type="text" class="form-control bg-white py-2"
                            id="daterangeselector" />

                        <span class="input-group-text text-secondary bg-white py-2" id="rangecalendarshow"
                            style="cursor:pointer;">
                            <i class="fa fa-calendar"></i>
                        </span>
                    </div> -->

                    <!-- Clear Button -->
                    <!-- <button class="btn btn-secondary btn-sm py-1 px-3 ms-2" id="clearfilter">
                        Clear
                    </button> -->

                </div>


                <!-- ROW 2 (Selected Users Row) -->
                <!-- <div class="mt-2">

                    <div id="selectedTeamContainer" class="d-flex flex-wrap gap-2"></div>
                </div> -->

            </div>

            <!-- Loading indicator -->
            <!-- <div id="loadingIndicator" style="display: none;" class="text-center mt-3">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p>Loading data...</p>
            </div> -->

            <!-- end datepicker & user drodpown  code  -->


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
                                    <th>Receiving</th>
                                    <th>Duration</th>
                                    <th>Total Scans</th>
                                    <th>Lines Scanned</th>
                                    <th>Qty Scanned</th>
                                    <th>Lines Per Hour</th>
                                    <th>Qty Per Hour</th>
                                    <th>Scans Per Hour</th>
                                    <th>#Upc Added</th>

                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($allemployeesDetailsData['data'])) { ?>

                                <?php foreach ($allemployeesDetailsData['data'] as $row) { ?>

                                <tr>
                                    <td><?= htmlspecialchars($row['full_name']); ?></td>
                                    <td>-</td>
                                    <td><?= (int)$row['total_scans']; ?></td>
                                    <td><?= (int)$row['total_parts']; ?></td>
                                    <td><?= (int)$row['total_pieces']; ?></td>
                                    <td><?= (int)$row['avg_parts_per_hour']; ?></td>
                                    <td><?= (int)$row['avg_pieces_per_hour']; ?></td>
                                    <td><?= (int)$row['avg_scans_per_hour']; ?></td>
                                    <td>0</td>
                                </tr>

                                <?php } ?>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>
                </div>
            </div>

        </div>
    </div>
    </div>


    <script type="text/javascript" src=" <?php echo $wmsAssets; ?>/plugins/jquery/jquery-3.7.min.js"></script>

    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/dataTables.buttons.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/buttons.dataTables.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- new -->
    <script src="<?php echo $wmsAssets; ?>/js/chart.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/plugins/js/moment.min.js"></script>
    <script src="<?php echo $wmsAssets; ?>/vendor/daterangepicker/daterangepicker.js"></script>
    <script src="<?php echo $wmsAssets; ?>/js/charts.loader.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>



    <script>
    // Use proper PHP escaping for JavaScript output
    const startDateFromPHP = <?php echo json_encode($start_date); ?>;
    const endDateFromPHP = <?php echo json_encode($end_date); ?>;
    const userIdsFromPHP = <?php echo json_encode(isset($_GET['user_ids']) ? $_GET['user_ids'] : ""); ?>;

    $(document).ready(function() {
        $('#sidebarToggle').click(function() {
            $('#sidebar').toggleClass('hide');
            $('#mainContent').toggleClass('full');
        });
        $('#inventoryTable').DataTable({
            ordering: true,
            paging: false,
            searching: false,
            info: false,
            lengthChange: false,
            language: {
                emptyTable: "No Data Found"
            }
        });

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

            if (userIds.length > 0)
                url.searchParams.set('user_ids', userIds);
            else
                url.searchParams.set('user_ids', 'none');

            window.location.href = url.toString();
        }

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



        ////////////////////////////////////////////////////////////
        // Date Range Picker
        ////////////////////////////////////////////////////////////

        const initialStart = moment(startDateFromPHP, "YYYY-MM-DD", true);
        const initialEnd = moment(endDateFromPHP, "YYYY-MM-DD", true);

        const startDate = initialStart.isValid() ? initialStart : moment();
        const endDate = initialEnd.isValid() ? initialEnd : moment();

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

        $('#daterangeselector').val(
            startDate.format('MMMM D, YYYY') + ' - ' + endDate.format('MMMM D, YYYY')
        );

        ////////////////////////////////////////////////////////////
        // Clear filter
        ////////////////////////////////////////////////////////////

        $('#clearfilter').on('click', function() {

            const today = moment().format('YYYY-MM-DD');
            const url = new URL(window.location.href);

            url.searchParams.set('start_date', today);
            url.searchParams.set('end_date', today);
            url.searchParams.set('user_ids', 'none');

            window.location.href = url.toString();

        });

    });
    </script>
</body>

</html>