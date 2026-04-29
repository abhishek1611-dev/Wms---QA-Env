<?php
session_start();
require($_SESSION["wms"]["wmsConfig"]);
require_once("{$_SESSION['wms']['wmsInclude']}/chklogin.php");

// Initialize all request variables
foreach ($_REQUEST as $key => $value) {
    $$key = $value;
}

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
$UserID = $_SESSION['wms']['UserID'];
$excel_filepath = "{$_SESSION['wms']['wmsHome']}/ImportExcelFile.xlsx";

//$wmsIp = $_SERVER['HTTP_HOST'];
$rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/CreateBatchCount_srv.php";
$rest_url = "{$wmsServer}/CreateBatchCount_srv.php";
$wmsHome = $_SESSION['wms']['wmsHome'];
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";

$groupId = $_SESSION['wms']['GroupID'];
$spriv_thru = $_SESSION['wms']['spriv_thru'];

$spriv_thru = $_SESSION['wms']['spriv_thru'];


require_once "{$_SESSION['wms']['wmsInclude']}/restSrv.php";
$scad_id = isset($_GET['scad_id']) ? $_GET['scad_id'] : '';
$count_num = isset($_GET['count_num']) ? $_GET['count_num'] : '';

$req = [
    "action" => "getScheduleById",
    "scad_id" => $scad_id,
    "count_num" => $count_num,
    "companyID" => $_SESSION['wms']['wmsDefComp']
];

$ret = restSrv($rest_url_get_batch, $req);
$invBatches = json_decode($ret, true);




require_once("{$wmsDir}/config.php");
require_once("{$wmsInclude}/db_main.php");
require_once("{$wmsInclude}/get_option.php");
$db     = new WMS_DB();
$host_qty_option_val = get_option($db, 0, 9105);

// Inventory Details Flag sending true
$isFromInventoryDetails = isset($_GET['inventory_details_page']) && $_GET['inventory_details_page'] === 'true';
require_once("{$wmsDir}/INV/DashBordUI/navbar.php");
require_once("{$wmsDir}/INV/DashBordUI/Sidebar.php");





// Build conditional HTML blocks *before* the heredoc
$varianceHtml = '';
if (isset($invBatches['count_status']) && $invBatches['count_status'] > 0) {

    $varianceHtml = <<<HTML
    <div class="col-md-3 ms-auto d-flex justify-content-center" id="firstdiv">
        <div class="form-check my-1">
            <label class="form-check-label ml-4">
                <input type="checkbox" style="border: 1px solid #000;" class="form-check-input" name=""
                    id="showVarianceCheckbox" value="checkedValue">
                <b> Show Variance Only</b>
            </label>
            <button class="btn btn-primary btn-sm mx-5" type="button" id="btn-refresh">Refresh</button>
        </div>
    </div>
HTML;
}

$buttonsHtml = '';
if (isset($invBatches['count_status']) && $invBatches['count_status'] >= 1 && $invBatches['count_status'] <= 8) {

    $buttonsHtml = <<<HTML
    <div class="col-md-6 ms-auto d-flex justify-content-end" id="thirddiv">
    
    <button type="button" id="assign-user-btn" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#AssigntableModal"  style="background: #3955B8; min-width: 130px; width: auto; height: 35px;">
      Assign Users
    </button>

  <div class="modal fade" id="AssigntableModal" tabindex="-1" aria-labelledby="AssigntableModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content" >
        <div class="modal-header">
        <div class="d-flex justify-content-between align-items-center w-100">
  <h6 class="modal-title" id="AssigntableModalLabel">Assign Users</h6>
  <h6 id="assignStatus" class="modal-title"></h6>
</div>          
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
               <div style="height:350px; overflow-y:auto;">
          <table id="userDataTable" class="display table table-bordered" style="width:100%">
            <thead>
              <tr>
                <th><input type="checkbox" id="selectAllHeader"></th>
                <th>User ID</th>
                <th>Username</th>
                <th>First Name</th>
                <th>Last Name</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div> </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-primary" id="submitSelected">Save</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div> 

  <button type="button" id="completBatchfinalizecount" style="background: #3955B8; min-width: 152px; width: auto;  height: 35px;"
            class="btn btn-primary mx-2">
           Mark As Counted 
        </button>
        <a class="btn btn-secondary btn-sm" id="save-to-recount" role="button"
            style="background: #3955B8; min-width: 154px; width: auto;  height: 35px">
            Save To Recount
        </a>
        <button type="button" id="finalizecount" style="background: #3955B8;min-width: 130px; width: auto; height: 35px;"
            class="btn btn-primary mx-2">
            Finalize Count
        </button>
       
        <a class="btn btn-secondary btn-sm mx-2" id="approve-to-recount" role="button"
            style="background: #3955B8; min-width: 130px; width: auto;  height: 35px">
            Approve Recount
        </a>
        <a class="btn btn-secondary btn-sm" id="ignore-to-recount" role="button"
            style="background: #3955B8; min-width: 130px; width: auto;  height: 35px">
            Ignore Recount
        </a>
       
      
    </div>
HTML;
}

$recountTabHtml = '';
if (isset($invBatches['count_status']) && $invBatches['count_status'] <= 8) {
    if ($invBatches['count_status'] > 0) {
        $recountTabHtml = <<<HTML
    <li class="nav-item" role="presentation" id="recount-tab">
        <button class="nav-link text-black" style="width: 122px;" data-bs-toggle="tab" data-bs-target="#recount"
            type="button" role="tab" aria-controls="recount" aria-selected="false">Recount</button>
    </li>
HTML;
    }
}

$binOrPartHtml = '';
if (isset($invBatches['by_bin_or_part']) && $invBatches['by_bin_or_part'] == 0) {
    $binOrPartHtml = <<<HTML
    <div class="col-md-4">
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <span style="margin-top:-9px;font-size: 16px">Bin From -</span>
            <b>
                <p class="" style="font-size: 16px;" id="byBinFrom"></p>
            </b>
        </li>
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <span style="margin-top:-9px;font-size: 16px">Bin To -</span>
            <b>
                <p class="" style="font-size: 16px;" id="byBinTo"></p>
            </b>
        </li>
    </div>
HTML;
}

$countStatus9Html = '';
if (isset($invBatches['count_status']) && $invBatches['count_status'] == 9) {
    $countStatus9Html = <<<HTML
    <div class="">
        <ul class="list-group">
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <span style="margin-top:-9px;font-size: 16px"> Total Part Variance - </span>
                <b>
                    <p class="" style="font-size: 16px;" id="totalPartVarience"></p>
                </b>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <span style="margin-top:-9px;font-size: 16px"> Total Variance Cost - </span>
                <b>
                    <p class="" style="font-size: 16px;" id="totalVarianceDollar"></p>
                </b>
            </li>
            <div id="results" class="mb-3">
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span style="margin-top:-9px;font-size: 16px"> Total Scanned Parts- </span>
                    <b>
                        <p class="" style="font-size: 16px;" id="totalScannedParts"> </p>
                    </b>
                </li>
            </div>
        </ul>
    </div>
HTML;
}

$htm = <<<HTML
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Review Count Batch</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="{$wmsAssets}/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/plugins/tabulator/dist/css/tabulator_bootstrap5.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/all.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/select2.min.css">
     <link rel="stylesheet" href="{$wmsHome}/INV/css/inventory-dashboard.css">
    <link rel="stylesheet" href="{$wmsHome}/INV/css/create-count.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/buttons.dataTables.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/font-awesome.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="{$wmsAssets}/vendor/daterangepicker/daterangepicker.css">
    <!-- <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css"/> -->
    <link rel="stylesheet" href="{$wmsAssets}/css/jquery.dataTables.min.css">
    <!-- start Dashboard Navbar and sidebar link -->
    <link rel="stylesheet" href="{$wmsHome}/INV/css/dashboard_ui.css">
<!-- End Dashboard Navbar and sidebar link -->
<style>
/* Prevent row background change on checkbox focus */
.body-checkbox:focus {
    outline: none !important;
    box-shadow: none !important;
}

/* Optional: remove any hovered or selected row background color */
.tabulator-row:hover,
.tabulator-row.tabulator-selected {
    background-color: transparent !important;
}
</style>
</head>

<body>
    <input type="hidden" id="rest-url" value="{$rest_url}" />
    <input type="hidden" id="wmsDefComp" value="{$_SESSION['wms']['wmsDefComp']}" />
    <input type="hidden" id="wmsLogUser" value="{$_SESSION['wms']['UserID']}" />
    <input type="hidden" id="UserID" value="{$_SESSION['wms']['UserID']}" />
    <input type="hidden" id="wmsInv" value="{$wmsInv}" />
    <input type="hidden" id="host_qty_option_val" value="{$host_qty_option_val}" />
    <input type="hidden" id="groupId" value="{$groupId}" />
    <input type="hidden" id="spriv_thru" value="{$spriv_thru}" />

    <!-- Navbar & Sidebar -->
   
<!-- Main Content -->
<div id="removableWrapper">
  <div class="main-content" id="mainContent">
    <div class="container py-4">
      <div class="col-12 main-content-div1">

            <div class="container-fluid">
                <div class="row  align-items-center">
                    <div class="col-md-3" id="seconddiv">
                        <h6>Review Count Screen  <b> Count ID: <span id="countId"></span></b></h6>
                    </div>
                    {$varianceHtml}
                    {$buttonsHtml}
                </div>
            </div>

            <!-- Tabulator Table -->
            <div class="row">
                <!-- tab section started  -->
                <ul class="nav nav-tabs d-flex align-items-center" id="myTab" role="tablist" style="margin-top:-4px">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active text-black" style="width: 122px;margin-left:10px" id="home-tab"
                            data-bs-toggle="tab" data-bs-target="#home" type="button" role="tab" aria-controls="home"
                            aria-selected="true">Review</button>
                    </li>
                    {$recountTabHtml}
                    <li class="ms-auto">
                        <!-- margin auto pushes this to far right -->
                        <button type="button" id="exportToCsv"
                            style="background: #3955B8; min-width: 130px; width: auto;  height: 35px;"
                            class="btn btn-primary mx-2">
                            Export CSV <img width="24" height="24"
                                src="https://img.icons8.com/pulsar-line/48/export-csv.png" alt="export-csv" />
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="myTabContent">
                    <div class="tab-pane fade show active" id="home" role="tabpanel" aria-labelledby="home-tab">
                    </div>
                    <div class="tab-pane fade" id="recount" role="tabpadiv" aria-labelledby="recount-tab">
                    </div>
                    <div id="example-table"></div>
                </div>
                <!-- tab section End  -->
            </div>

            <div class="container-fluid px-3" id="bottom-calculate-grid">
                <ul class="list-group">
                    <div class="row mt-2">

                        <div class="col-md-6">
                            <h5>Review Count Batch <b> Screen Data: <span id="countId"></span></b></h5>
                        </div>

                        <div class="col-md-4">
                            <button type="button" id="approve-to-count-status"
                                style="background: #3955B8; width: 200px; height: 35px" class="btn btn-primary me-2">
                                Approve To Count
                            </button>
                        </div>


                    </div>
                    <div class="row mt-2">
                        {$binOrPartHtml}
                        <div class="col-md-4">
                            <div id="results" class="mb-3">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span style="margin-top:-9px;font-size: 16px"> Total Bins - </span>
                                    <b>
                                        <p class="" style="font-size: 16px;" id="distinctBins"></p>
                                    </b>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span style="margin-top:-9px;font-size: 16px"> Total Parts - </span>
                                    <b>
                                        <p class="" style="font-size: 16px;" id="totalPartType"></p>
                                    </b>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span style="margin-top:-9px;font-size: 16px"> Total Parts Quantity - </span>
                                    <b>
                                        <p class="" style="font-size: 16px;" id="totalPartNumbers"> </p>
                                    </b>
                                </li>
                            </div>
                        </div>
                        <div class="col-md-4">
                            {$countStatus9Html}
                        </div>
                    </div>
                </ul>
            </div>


        </div>
    </div>
</div>

<script type="text/javascript" src="{$wmsAssets}/plugins/jquery/jquery-3.7.min.js"></script>
<script src="{$wmsAssets}/plugins/bootstrap/js/bootstrap.min.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/tabulator/dist/js/tabulator.min.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/sweetalert2.js"></script>

<script src="{$wmsHome}/INV/js/inventoryCountTable.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/dataTables.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/dataTables.buttons.js"></script>
<script type="text/javascript" src="{$wmsAssets}/plugins/js/buttons.dataTables.js"></script>

<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script> --



<script>
function addToRecount() {
    saveCreateCount($("#wmsDefComp").val(), $("#UserID").val())
}
window.scrollTo({
    top: 0,
    behavior: "smooth",
});
$(document).ready(function() {
  let classesRemoved = false; // flag to track state

  $('#sidebarToggle').on('click', function() {
    $('#sidebar').toggleClass('hide');
    $('#mainContent').toggleClass('full');

    const mainContent = $('#mainContent'); // #mainContent div
    const container = mainContent.children('.container.py-4'); // second div
    const mainContentDiv = container.children('.col-12.main-content-div1'); // third div
    const firstDiv = $('#firstdiv');
    const secondDiv = $('#seconddiv');
    const thirdDiv = $('#thirddiv');
    if (!classesRemoved) {
      // Remove the specific classes
      mainContent.removeClass('main-content');
      container.removeClass('container py-4');
      mainContentDiv.removeClass('col-12 main-content-div1');
      firstDiv.css('margin-top', '78px');
      secondDiv.css('margin-top', '78px');
      thirdDiv.css('margin-top', '78px');
      classesRemoved = true;
    } else {
      // Add back the classes
      mainContent.addClass('main-content');
      container.addClass('container py-4');
      mainContentDiv.addClass('col-12 main-content-div1');
        // Remove the margin-top inline style to revert
        firstDiv.css('margin-top', '78px');
      secondDiv.css('margin-top', '78px');
      thirdDiv.css('margin-top', '78px');


      classesRemoved = false;
    }
  });
});

const HomeDirurl = '<?php echo addslashes($wmsHome); ?>';
</script>

</body>

</html>
HTML;

echo $htm;
?>
