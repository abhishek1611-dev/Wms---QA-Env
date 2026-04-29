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
$wmsHome = $_SESSION['wms']['wmsHome'];

$wmsAssets = $_SESSION['wms']['wmsAssets'];
$wmsServer = $_SESSION['wms']['wmsServer'];
$excel_filepath = "{$_SESSION['wms']['wmsHome']}/ImportExcelFile.xlsx";
$wmsInv = "{$wmsHome}/INV/inventoryDashboard.php";

//this is old url
// $wmsIp = $_SERVER['HTTP_HOST'];
// $rest_url_get_batch = "http://{$wmsIp}{$wmsServer}/CreateBatchCount_srv.php";
// $rest_url = "{$wmsServer}/CreateBatchCount_srv.php";


//this is New url
$wmsIp = $_SESSION['wms']['wmsIp'];
$prefix = "http://";
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on") {
    $prefix = "https://";
}

$rest_url_get_batch = "{$prefix}{$_SERVER['HTTP_HOST']}{$_SESSION['wms']['wmsServer']}/CreateBatchCount_srv.php";
$rest_url = "{$prefix}{$_SERVER['HTTP_HOST']}{$_SESSION['wms']['wmsServer']}/CreateBatchCount_srv.php";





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

// Build conditional HTML blocks *before* the heredoc

$varianceHtml = '';
if (isset($invBatches['count_status']) && $invBatches['count_status'] > 0) {
    $varianceHtml = <<<HTML
    <div class="col-md-4 d-flex justify-content-between">
        <div class="form-check my-1">
            <label class="form-check-label ml-4">
                <input type="checkbox" style="border: 1px solid #000;" class="form-check-input" name="" id="showVarianceCheckbox" value="checkedValue">
                <b> Show Variance Only</b>
            </label>
            <button class="btn btn-primary btn-sm mx-5" type="button" id="btn-refresh">Refresh</button>
        </div>
    </div>
HTML;
} else {
    $varianceHtml = '';  // Set empty string if condition is false
}

$buttonsHtml = '';
if (isset($invBatches['count_status']) && $invBatches['count_status'] >= 1 && $invBatches['count_status'] <= 8) {
    $buttonsHtml = <<<HTML
    <div class="col-md-4 ms-auto d-flex justify-content-start">
        <button type="button" id="finalizecount" style="background: #3955B8; width: 200px; height: 35px" class="btn btn-primary me-2">
            Finalize Count
        </button>
        <a class="btn btn-secondary btn-sm" id="save-to-recount" role="button" style="background: #3955B8; width: 200px; height: 35px">
            Save To Recount
        </a>
        <a class="btn btn-secondary btn-sm" id="approve-to-recount" role="button" style="background: #3955B8; width: 200px; height: 35px">
            Approve Recount
        </a>
        <a class="btn btn-secondary btn-sm mx-2" id="ignore-to-recount" role="button" style="background: #3955B8; width: 200px; height: 35px">
            Ignore Recount
        </a>
    </div>
HTML;
} else {
    $buttonsHtml = '';  // Ensure variable is always set
}

$recountTabHtml = '';
if (isset($invBatches['count_status']) && $invBatches['count_status'] <= 8 && $invBatches['count_status'] > 0) {
    $recountTabHtml = <<<HTML
    <li class="nav-item" role="presentation" id="recount-tab">
        <button class="nav-link text-black" style="width: 122px;" data-bs-toggle="tab" data-bs-target="#recount" type="button" role="tab" aria-controls="recount" aria-selected="false">Recount</button>
    </li>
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
} else {
    $binOrPartHtml = '';  // Ensure variable is always set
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
    <!-- <link rel="stylesheet" href="{$wmsAssets}/css/jquery.dataTables.min.css"> -->
    <link rel="stylesheet" href="{$wmsAssets}/css/jquery.dataTables.css">
    <link rel="stylesheet" href="{$wmsAssets}/vendor/daterangepicker/daterangepicker.css">
    
</head>

<body>
    <input type="hidden" id="wmsDefComp" value="{$_SESSION['wms']['wmsDefComp']}" />
    <input type="hidden" id="UserID" value="{$_SESSION['wms']['UserID']}" />
    <input type="hidden" id="rest-url" value="{$rest_url}" />
    <input type="hidden" id="HomeDir" value="{$wmsHome}" />
    <input type="hidden" id="wmsInv" value="{$wmsInv}" />
    <div class="container-fluid">
        <div class="row my-3 align-items-center">
            <div class="col-md-4">
                <h5>Review Count Screen <b> Count ID: <span id="countId"></span><span id="countId2"></span></b></h5>
            </div>
            {$varianceHtml}
            {$buttonsHtml}
        </div>
    </div>

    <!-- Tabulator Table -->
    <div class="row">
        <!-- tab section started  -->
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active text-black" style="width: 122px;" id="home-tab" data-bs-toggle="tab" data-bs-target="#home" type="button" role="tab" aria-controls="home" aria-selected="true">Review</button>
            </li>
            {$recountTabHtml}
        </ul>
        <div class="tab-content" id="myTabContent">
            <div class="tab-pane fade show active" id="home" role="tabpanel" aria-labelledby="home-tab"></div>
            <div class="tab-pane fade" id="recount" role="tabpadiv" aria-labelledby="recount-tab"></div>
            <div id="example-table"></div>
        </div>
        <!-- tab section End  -->
    </div>


    






    <!-- <div class="container-fluid px-3" id="bottom-calculate-grid">
        <ul class="list-group">
            <div class="row mt-2">
                <h5>Review Count Batch <b> Screen Data: <span id="countId"></span> <span id="countId2"></span></b></h5>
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
                            <span style="margin-top:-9px;font-size: 16px"> Total Part Type -</span>
                            <b>
                                <p class="" style="font-size: 16px;" id="totalPartType"></p>
                            </b>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span style="margin-top:-9px;font-size: 16px"> Total Parts - </span>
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
    </div> -->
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
                            <span style="margin-top:-9px;font-size: 16px"> Total Part Type -</span>
                            <b>
                                <p class="" style="font-size: 16px;" id="totalPartType"></p>
                            </b>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span style="margin-top:-9px;font-size: 16px"> Total Parts - </span>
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


    <!-- Scripts -->
    <script type="text/javascript" src="{$wmsAssets}/plugins/jquery/jquery-3.7.min.js"></script>
    <script src="{$wmsAssets}/plugins/bootstrap/js/bootstrap.min.js"></script>
    <script type="text/javascript" src="{$wmsAssets}/plugins/tabulator/dist/js/tabulator.min.js"></script>
    <script type="text/javascript" src="{$wmsAssets}/plugins/js/sweetalert2.js"></script>
    <script type="text/javascript" src="{$wmsHome}/INV/js/inventoryCountTableScheduleNew.js"></script>
   

    <script>
        function addToRecount() {
            saveCreateCount($("#wmsDefComp").val(), $("#UserID").val())
        }
        window.scrollTo({
            top: 0, 
            behavior: "smooth",
        });
    </script>
</body>

</html>
HTML;

echo $htm;
?>
